<?php

namespace App\Modules\Workshop\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ServiceReminderService
{
    /**
     * Create reminders for supported services recorded on a completed work order.
     */
    public function scheduleForWorkOrder(int $workOrderId): void
    {
        $workOrder = DB::table('work_orders')
            ->join('customers', 'customers.id', '=', 'work_orders.customer_id')
            ->join('vehicles', 'vehicles.id', '=', 'work_orders.vehicle_id')
            ->where('work_orders.id', $workOrderId)
            ->first([
                'work_orders.id',
                'work_orders.work_order_number',
                'work_orders.customer_id',
                'work_orders.vehicle_id',
                'work_orders.odometer',
                'work_orders.completed_at',
                'customers.central_user_id',
                'vehicles.odometer as vehicle_odometer',
            ]);
        abort_if($workOrder === null, 404);

        $serviceDate = $workOrder->completed_at === null
            ? now()
            : CarbonImmutable::parse($workOrder->completed_at);
        $odometer = (int) ($workOrder->odometer ?? $workOrder->vehicle_odometer);

        $services = DB::table('work_order_services')
            ->where('work_order_id', $workOrderId)
            ->get(['service_id', 'service_name']);
        $parts = DB::table('work_order_parts')
            ->where('work_order_id', $workOrderId)
            ->get(['part_name']);

        foreach ($services as $service) {
            $this->schedule($workOrder, $service->service_name, $serviceDate, $odometer, $service->service_id);
        }

        foreach ($parts as $part) {
            $this->schedule($workOrder, $part->part_name, $serviceDate, $odometer);
        }
    }

    /**
     * Create reminders for recognized service items on a cashier transaction.
     */
    public function scheduleForSale(int $saleId): void
    {
        $sale = DB::table('sales')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->leftJoin('vehicles', 'vehicles.id', '=', 'sales.vehicle_id')
            ->where('sales.id', $saleId)
            ->first([
                'sales.id',
                'sales.invoice_number',
                'sales.customer_id',
                'sales.vehicle_id',
                'sales.odometer',
                'sales.sold_at',
                'sales.created_at',
                'customers.central_user_id',
                'vehicles.odometer as vehicle_odometer',
            ]);

        if ($sale === null) {
            return;
        }

        $serviceDate = $sale->sold_at ?? $sale->created_at ?? now();
        $odometer = $sale->odometer === null && $sale->vehicle_odometer === null
            ? null
            : (int) ($sale->odometer ?? $sale->vehicle_odometer);

        $items = DB::table('sale_items')
            ->where('sale_id', $saleId)
            ->get(['service_id', 'item_name']);

        foreach ($items as $item) {
            $this->schedule($sale, $item->item_name, $serviceDate, $odometer, $item->service_id);
        }
    }

    /**
     * Reconcile persisted status values with the scheduled date and latest odometer.
     */
    public function refreshStatuses(): void
    {
        $reminders = DB::table('service_reminders')
            ->leftJoin('vehicles', 'vehicles.id', '=', 'service_reminders.vehicle_id')
            ->where('service_reminders.status', '!=', 'completed')
            ->get([
                'service_reminders.id',
                'service_reminders.status',
                'service_reminders.due_date',
                'service_reminders.next_service_date',
                'service_reminders.next_odometer_target',
                'vehicles.odometer as vehicle_odometer',
            ]);

        $today = now()->startOfDay();
        $dueSoon = $today->copy()->addDays(7);

        foreach ($reminders as $reminder) {
            $dueDate = $reminder->next_service_date ?? $reminder->due_date;
            $odometerReached = $reminder->next_odometer_target !== null
                && $reminder->vehicle_odometer !== null
                && (int) $reminder->vehicle_odometer >= (int) $reminder->next_odometer_target;

            if ($odometerReached || ($dueDate !== null && CarbonImmutable::parse($dueDate)->startOfDay()->lt($today))) {
                $status = 'overdue';
            } elseif ($dueDate !== null && CarbonImmutable::parse($dueDate)->startOfDay()->lte($dueSoon)) {
                $status = 'due_soon';
            } else {
                $status = 'upcoming';
            }

            if ($reminder->status !== $status) {
                DB::table('service_reminders')
                    ->where('id', $reminder->id)
                    ->update(['status' => $status, 'updated_at' => now()]);
            }
        }
    }

    private function schedule(
        object $record,
        string $itemName,
        mixed $serviceDate,
        ?int $odometer,
        ?int $serviceId = null,
    ): void {
        $rule = $this->ruleFor($itemName);
        if ($rule === null) {
            return;
        }

        $serviceDate = CarbonImmutable::parse($serviceDate);
        $nextServiceDate = $serviceDate->addMonthsNoOverflow($rule['months']);
        $serviceId ??= $this->matchingServiceId($rule['service_type']);
        $now = now();

        $values = [
            'customer_id' => $record->customer_id,
            'user_id' => $record->central_user_id,
            'vehicle_id' => $record->vehicle_id,
            'work_order_id' => property_exists($record, 'work_order_number') ? $record->id : null,
            'service_id' => $serviceId,
            'service_type' => $rule['service_type'],
            'last_service_date' => $serviceDate->toDateString(),
            'last_odometer' => $odometer,
            'next_service_date' => $nextServiceDate->toDateString(),
            'next_odometer_target' => $odometer === null ? null : $odometer + $rule['kilometers'],
            'due_date' => $nextServiceDate->toDateString(),
            'channel' => 'whatsapp',
            'status' => 'upcoming',
            'message' => 'Jadwal servis berikutnya: '.$rule['service_type'],
            'notes' => null,
            'updated_at' => $now,
        ];

        $existing = DB::table('service_reminders')
            ->where('customer_id', $record->customer_id)
            ->where('vehicle_id', $record->vehicle_id)
            ->where('service_type', $rule['service_type'])
            ->whereIn('status', ['upcoming', 'due_soon', 'overdue'])
            ->latest('id')
            ->first(['id']);

        if ($existing === null) {
            DB::table('service_reminders')->insert([
                ...$values,
                'created_at' => $now,
            ]);

            return;
        }

        DB::table('service_reminders')->where('id', $existing->id)->update($values);
    }

    /**
     * @return array{service_type: string, months: int, kilometers: int}|null
     */
    private function ruleFor(string $itemName): ?array
    {
        $name = mb_strtolower($itemName);

        if (str_contains($name, 'oli') || str_contains($name, 'oil')) {
            return ['service_type' => 'Ganti Oli', 'months' => 2, 'kilometers' => 2500];
        }

        $tuneUp = str_contains($name, 'tune up') || str_contains($name, 'tune-up');
        $sparkPlug = str_contains($name, 'busi') || str_contains($name, 'spark plug');
        if ($tuneUp || $sparkPlug) {
            return [
                'service_type' => $tuneUp && $sparkPlug
                    ? 'Tune Up & Ganti Busi'
                    : ($sparkPlug ? 'Ganti Busi' : 'Tune Up'),
                'months' => 4,
                'kilometers' => 4000,
            ];
        }

        if (str_contains($name, 'kampas rem') || str_contains($name, 'brake pad')) {
            return ['service_type' => 'Servis Kampas Rem', 'months' => 6, 'kilometers' => 6000];
        }

        if (str_contains($name, 'cvt')) {
            return ['service_type' => 'Servis CVT', 'months' => 6, 'kilometers' => 6000];
        }

        if (str_contains($name, 'aki') || str_contains($name, 'accu') || str_contains($name, 'battery')) {
            return ['service_type' => 'Servis Aki', 'months' => 6, 'kilometers' => 6000];
        }

        return null;
    }

    private function matchingServiceId(string $serviceType): ?int
    {
        $keywords = match ($serviceType) {
            'Ganti Oli' => ['oli', 'oil'],
            'Tune Up', 'Tune Up & Ganti Busi' => ['tune up', 'tune-up', 'busi'],
            'Ganti Busi' => ['busi', 'spark plug'],
            'Servis Kampas Rem' => ['kampas rem', 'brake pad'],
            'Servis CVT' => ['cvt'],
            'Servis Aki' => ['aki', 'accu', 'battery'],
            default => [],
        };

        if ($keywords === []) {
            return null;
        }

        return DB::table('service_catalog')
            ->where('is_active', true)
            ->where(function ($query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $query->orWhereRaw('LOWER(name) LIKE ?', ['%'.$keyword.'%']);
                }
            })
            ->value('id');
    }
}
