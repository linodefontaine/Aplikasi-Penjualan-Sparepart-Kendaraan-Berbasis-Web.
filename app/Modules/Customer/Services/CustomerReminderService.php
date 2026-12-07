<?php

namespace App\Modules\Customer\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Modules\Customer\Support\InteractsWithCustomerTenancy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CustomerReminderService
{
    use InteractsWithCustomerTenancy;

    /**
     * Collect reminders only from active tenant databases linked to this account.
     *
     * @return Collection<int, object>
     */
    public function forUser(User $user): Collection
    {
        $email = $this->customerEmail($user->email);
        $phoneCandidates = $this->phoneCandidates($user->getAttribute('phone'));
        $today = CarbonImmutable::today();

        return Tenant::query()
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->isActive())
            ->flatMap(function (Tenant $tenant) use ($user, $email, $phoneCandidates, $today): Collection {
                if (! $tenant->database()->manager()->databaseExists($tenant->database()->getName())) {
                    return collect();
                }

                return $tenant->run(function () use ($tenant, $user, $email, $phoneCandidates, $today): Collection {
                    $customerIds = DB::table('customers')
                        ->where(function (Builder $query) use ($user, $email, $phoneCandidates): void {
                            $query->where('central_user_id', $user->getKey());

                            if ($email !== null) {
                                $query->orWhereRaw('LOWER(email) = ?', [$email]);
                            }

                            if ($phoneCandidates !== []) {
                                $query->orWhere(function (Builder $query) use ($phoneCandidates): void {
                                    $this->wherePhoneMatches($query, $phoneCandidates);
                                });
                            }
                        })
                        ->pluck('id');

                    if ($customerIds->isEmpty()) {
                        return collect();
                    }

                    $reminders = DB::table('service_reminders')
                        ->join('customers', 'customers.id', '=', 'service_reminders.customer_id')
                        ->leftJoin('vehicles', 'vehicles.id', '=', 'service_reminders.vehicle_id')
                        ->whereIn('service_reminders.customer_id', $customerIds)
                        ->where('service_reminders.status', '!=', 'completed')
                        ->orderByRaw('COALESCE(service_reminders.next_service_date, service_reminders.due_date)')
                        ->get([
                            'service_reminders.id',
                            'service_reminders.service_id',
                            'service_reminders.service_type',
                            'service_reminders.last_service_date',
                            'service_reminders.last_odometer',
                            'service_reminders.next_service_date',
                            'service_reminders.next_odometer_target',
                            'service_reminders.due_date',
                            'service_reminders.status',
                            'service_reminders.notes',
                            'service_reminders.message',
                            'customers.name as customer_name',
                            'vehicles.brand as vehicle_brand',
                            'vehicles.model as vehicle_model',
                            'vehicles.license_plate',
                            'vehicles.odometer as current_odometer',
                        ]);

                    $services = DB::table('service_catalog')
                        ->where('is_active', true)
                        ->get(['id', 'name']);

                    return $reminders->map(function (object $reminder) use ($tenant, $today, $services): object {
                        $reminder->tenant_id = $tenant->getTenantKey();
                        $reminder->tenant_name = $tenant->getAttribute('tenant_name');
                        $reminder->next_service_date = $reminder->next_service_date ?? $reminder->due_date;
                        $reminder->service_type = $reminder->service_type ?: 'Servis Berkala';

                        $dueDate = $reminder->next_service_date === null
                            ? null
                            : CarbonImmutable::parse($reminder->next_service_date)->startOfDay();
                        $daysRemaining = $dueDate === null ? null : (int) $today->diffInDays($dueDate, false);
                        $odometerReached = $reminder->next_odometer_target !== null
                            && $reminder->current_odometer !== null
                            && (int) $reminder->current_odometer >= (int) $reminder->next_odometer_target;
                        $reminder->days_remaining = $daysRemaining;
                        $reminder->remaining_km = $reminder->next_odometer_target === null
                            || $reminder->current_odometer === null
                            ? null
                            : max(0, (int) $reminder->next_odometer_target - (int) $reminder->current_odometer);
                        $reminder->display_status = $odometerReached || ($daysRemaining !== null && $daysRemaining < 0)
                            ? 'overdue'
                            : ($daysRemaining !== null && $daysRemaining <= 7 ? 'due_soon' : 'upcoming');
                        $reminder->booking_service_id = $services
                            ->first(fn (object $service): bool => (int) $service->id === (int) $reminder->service_id)?->id
                            ?? $this->matchingServiceId($services, $reminder->service_type);

                        return $reminder;
                    });
                });
            })
            ->sortBy(fn (object $reminder): string => (string) ($reminder->next_service_date ?? '9999-12-31'))
            ->take(30)
            ->values();
    }

    /**
     * @param  Collection<int, object>  $services
     */
    private function matchingServiceId(Collection $services, string $serviceType): ?int
    {
        $keywords = match ($serviceType) {
            'Ganti Oli' => ['oli', 'oil'],
            'Tune Up', 'Tune Up & Ganti Busi' => ['tune up', 'tune-up', 'busi'],
            'Ganti Busi' => ['busi', 'spark plug'],
            'Servis Kampas Rem' => ['kampas rem', 'brake pad'],
            'Servis CVT' => ['cvt'],
            'Servis Aki' => ['aki', 'accu', 'battery'],
            default => [mb_strtolower($serviceType)],
        };

        $service = $services->first(function (object $service) use ($keywords): bool {
            $name = mb_strtolower($service->name);

            return collect($keywords)->contains(fn (string $keyword): bool => str_contains($name, $keyword));
        });

        return $service === null ? null : (int) $service->id;
    }
}
