<?php

namespace App\Modules\Platform\Services;

use App\Models\SubscriptionPlan;
use InvalidArgumentException;

class TenantPackageCatalog
{
    /**
     * @return array<string, array{
     *     name: string,
     *     price: string,
     *     amount: int,
     *     description: string,
     *     employee_limit: int|null,
     *     cashier_limit: int|null,
     *     mechanic_limit: int|null,
     *     benefits: list<string>,
     *     is_active: bool,
     *     is_recommended: bool
     * }>
     */
    public function all(bool $activeOnly = true): array
    {
        $centralConnection = (string) config(
            'tenancy.database.central_connection',
            config('database.default'),
        );
        if (! array_key_exists($centralConnection, config('database.connections', []))) {
            $centralConnection = (string) config('database.default');
        }

        $plan = (new SubscriptionPlan())->setConnection($centralConnection);

        return $plan->newQuery()
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function (SubscriptionPlan $plan): array {
                $benefits = $plan->benefits ?? [];
                $amount = (int) $plan->monthly_price;

                return [
                    $plan->slug => [
                        'name' => $plan->name,
                        'price' => $this->priceLabel($amount),
                        'amount' => $amount,
                        'description' => implode(' ', $benefits),
                        'employee_limit' => $plan->mechanic_limit,
                        'cashier_limit' => $plan->cashier_limit,
                        'mechanic_limit' => $plan->mechanic_limit,
                        'benefits' => $benefits,
                        'is_active' => (bool) $plan->is_active,
                        'is_recommended' => (bool) $plan->is_recommended,
                    ],
                ];
            })
            ->all();
    }

    public function employeeLimit(mixed $package): ?int
    {
        return $this->limitForPosition($package, 'Mekanik');
    }

    public function limitForPosition(mixed $package, string $position): ?int
    {
        if (! is_string($package) || ! array_key_exists($package, $plans = $this->all(false))) {
            throw new InvalidArgumentException('Tenant package is not supported.');
        }

        return str_contains(mb_strtolower($position), 'kasir')
            ? $plans[$package]['cashier_limit']
            : $plans[$package]['mechanic_limit'];
    }

    private function priceLabel(int $amount): string
    {
        return $amount >= 1000 && $amount % 1000 === 0
            ? 'Rp '.number_format($amount / 1000, 0, ',', '.').'rb / bln'
            : 'Rp '.number_format($amount, 0, ',', '.').' / bln';
    }
}
