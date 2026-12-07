<?php

namespace App\Modules\Customer\Support;

use App\Models\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

trait InteractsWithCustomerTenancy
{
    /**
     * Resolve an active tenant or abort with 404.
     *
     * @param  list<string>  $with
     */
    private function activeTenant(string $id, array $with = []): Tenant
    {
        $query = Tenant::query();
        if ($with !== []) {
            $query->with($with);
        }

        $tenant = $query->findOrFail($id);
        abort_unless($tenant->isActive(), 404);

        return $tenant;
    }

    /**
     * Subquery of spare part quantities reserved by pending marketplace orders.
     */
    private function reservedPartsSubquery(): Builder
    {
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->where('sales.status', 'pending')
            ->whereNotNull('sales.fulfillment_method')
            ->whereNotNull('customers.central_user_id')
            ->select('sale_items.spare_part_id')
            ->selectRaw('SUM(sale_items.quantity) as reserved_quantity')
            ->groupBy('sale_items.spare_part_id');
    }

    private function customerEmail(?string $email): ?string
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)
            || str_ends_with(mb_strtolower((string) $email), '@accounts.amahay.invalid')) {
            return null;
        }

        return mb_strtolower($email);
    }

    /**
     * @return list<string>
     */
    private function phoneCandidates(?string $phone): array
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '');
        if ($digits === '') {
            return [];
        }

        $candidates = [$digits];
        if (str_starts_with($digits, '62')) {
            $candidates[] = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $candidates[] = '62'.substr($digits, 1);
        }

        return array_values(array_unique($candidates));
    }

    /**
     * @param  list<string>  $phoneCandidates
     */
    private function wherePhoneMatches(Builder $query, array $phoneCandidates, string $column = 'phone'): void
    {
        $phoneDigits = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$column}, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
        $placeholders = implode(', ', array_fill(0, count($phoneCandidates), '?'));

        $query->whereRaw("{$phoneDigits} IN ({$placeholders})", $phoneCandidates);
    }
}
