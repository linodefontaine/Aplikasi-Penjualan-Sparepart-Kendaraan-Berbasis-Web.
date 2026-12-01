<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerServiceController extends Controller
{
    public function status(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('bengkel.cek-servis', [
            'search' => $search,
            'workOrders' => $this->workOrders($request->user(), $search, $search === ''),
        ]);
    }

    public function history(Request $request): View
    {
        return view('bengkel.riwayat', [
            'workOrders' => $this->workOrders($request->user(), includeStandaloneSales: true),
        ]);
    }

    public function historyDetail(Request $request, string $tenantId, string $code): View
    {
        $tenant = Tenant::query()->with('domains')->findOrFail($tenantId);
        abort_unless($tenant->isActive(), 404);

        $email = $this->customerEmail($request->user()->email);
        $phoneCandidates = $this->phoneCandidates($request->user()->phone);

        $detail = $tenant->run(function () use ($request, $tenant, $email, $phoneCandidates, $code): ?array {
            $customerIds = $this->customerIds($request->user(), $email, $phoneCandidates);
            if ($customerIds->isEmpty()) {
                return null;
            }

            $workOrder = DB::table('work_orders')
                ->join('customers', 'customers.id', '=', 'work_orders.customer_id')
                ->join('vehicles', 'vehicles.id', '=', 'work_orders.vehicle_id')
                ->leftJoin('employees', 'employees.id', '=', 'work_orders.mechanic_id')
                ->whereIn('work_orders.customer_id', $customerIds)
                ->where('work_orders.work_order_number', $code)
                ->first([
                    'work_orders.*',
                    'customers.name as customer_name',
                    'vehicles.license_plate',
                    'vehicles.brand as vehicle_brand',
                    'vehicles.model as vehicle_model',
                    'vehicles.year as vehicle_year',
                    'employees.name as mechanic_name',
                ]);

            if ($workOrder !== null) {
                $services = DB::table('work_order_services')
                    ->where('work_order_id', $workOrder->id)
                    ->get(['service_name', 'quantity', 'unit_price', 'subtotal']);
                $workOrderParts = DB::table('work_order_parts')
                    ->where('work_order_id', $workOrder->id)
                    ->get(['sku', 'part_name', 'quantity', 'unit_price', 'subtotal']);
                $sales = DB::table('sales')
                    ->where('work_order_id', $workOrder->id)
                    ->where(function (Builder $query) use ($workOrder): void {
                        $query->whereNull('customer_id')
                            ->orWhere('customer_id', $workOrder->customer_id);
                    })
                    ->orderBy('created_at')
                    ->get();
                $payments = DB::table('payments')
                    ->whereIn('sale_id', $sales->pluck('id'))
                    ->orderByDesc('id')
                    ->get()
                    ->unique('sale_id')
                    ->keyBy('sale_id');
                $saleItems = DB::table('sale_items')
                    ->whereIn('sale_id', $sales->pluck('id'))
                    ->get()
                    ->groupBy('sale_id');

                $sales = $sales->map(function (object $sale) use ($payments, $saleItems, $workOrder): object {
                    $sale->payment = $payments->get($sale->id);
                    $sale->items = $saleItems->get($sale->id, collect());
                    $sale->can_pay = $sale->status === 'pending'
                        && $sale->payment?->status === 'pending'
                        && ($sale->customer_id === null || (int) $sale->customer_id === (int) $workOrder->customer_id);

                    return $sale;
                });

                return [
                    'tenant' => $tenant,
                    'entryType' => 'work_order',
                    'record' => $workOrder,
                    'services' => $services,
                    'workOrderParts' => $workOrderParts,
                    'sales' => $sales,
                    'items' => collect(),
                    'payment' => null,
                    'workOrder' => null,
                    'total' => $sales->isNotEmpty()
                        ? $sales->sum('total')
                        : $services->sum('subtotal') + $workOrderParts->sum('subtotal'),
                ];
            }

            $sale = DB::table('sales')
                ->join('customers', 'customers.id', '=', 'sales.customer_id')
                ->whereIn('sales.customer_id', $customerIds)
                ->where('sales.invoice_number', $code)
                ->first([
                    'sales.*',
                    'customers.name as customer_name',
                    'customers.central_user_id',
                ]);

            if ($sale === null) {
                return null;
            }

            $payment = DB::table('payments')
                ->where('sale_id', $sale->id)
                ->orderByDesc('id')
                ->first();
            $items = DB::table('sale_items')
                ->where('sale_id', $sale->id)
                ->get();
            $workOrder = $sale->work_order_id === null
                ? null
                : DB::table('work_orders')
                    ->join('vehicles', 'vehicles.id', '=', 'work_orders.vehicle_id')
                    ->where('work_orders.id', $sale->work_order_id)
                    ->whereIn('work_orders.customer_id', $customerIds)
                    ->first([
                        'work_orders.id',
                        'work_orders.work_order_number',
                        'work_orders.status',
                        'work_orders.customer_id',
                        'work_orders.vehicle_id',
                        'work_orders.complaint',
                        'work_orders.created_at',
                        'vehicles.license_plate',
                        'vehicles.brand as vehicle_brand',
                        'vehicles.model as vehicle_model',
                        'vehicles.year as vehicle_year',
                    ]);

            $sale->can_pay = $sale->status === 'pending'
                && $payment?->status === 'pending'
                && (int) $sale->central_user_id === (int) $request->user()->getKey();

            return [
                'tenant' => $tenant,
                'entryType' => 'sale',
                'record' => $sale,
                'services' => collect(),
                'workOrderParts' => collect(),
                'sales' => collect(),
                'items' => $items,
                'payment' => $payment,
                'workOrder' => $workOrder,
                'total' => $sale->total,
            ];
        });

        abort_if($detail === null, 404);

        return view('bengkel.riwayat-detail', $detail);
    }

    /**
     * @return Collection<int, object>
     */
    private function workOrders(
        User $user,
        string $search = '',
        bool $activeOnly = false,
        bool $includeStandaloneSales = false,
    ): Collection {
        $email = $this->customerEmail($user->email);
        $phoneCandidates = $this->phoneCandidates($user->phone);

        return Tenant::query()
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->isActive())
            ->flatMap(function (Tenant $tenant) use ($user, $email, $phoneCandidates, $search, $activeOnly, $includeStandaloneSales): Collection {
                return $tenant->run(function () use ($tenant, $user, $email, $phoneCandidates, $search, $activeOnly, $includeStandaloneSales): Collection {
                    $customerIds = DB::table('customers')
                        ->where(function (Builder $query) use ($user, $email, $phoneCandidates): void {
                            $query->where('central_user_id', $user->getKey())
                                ->orWhere(function (Builder $query) use ($email, $phoneCandidates): void {
                                    $query->whereNull('central_user_id')
                                        ->where(function (Builder $query) use ($email, $phoneCandidates): void {
                                            if ($email !== null) {
                                                $query->whereRaw('LOWER(email) = ?', [$email]);
                                            } elseif ($phoneCandidates !== []) {
                                                $this->wherePhoneMatches($query, $phoneCandidates);
                                            } else {
                                                $query->whereRaw('1 = 0');
                                            }
                                        });
                                });
                        })
                        ->pluck('id');

                    if ($customerIds->isEmpty()) {
                        return collect();
                    }

                    $workOrders = DB::table('work_orders')
                        ->join('customers', 'customers.id', '=', 'work_orders.customer_id')
                        ->join('vehicles', 'vehicles.id', '=', 'work_orders.vehicle_id')
                        ->leftJoin('employees', 'employees.id', '=', 'work_orders.mechanic_id')
                        ->whereIn('work_orders.customer_id', $customerIds)
                        ->when($activeOnly, function (Builder $query) use ($user): void {
                            $query->where(function (Builder $query) use ($user): void {
                                $query->whereIn('work_orders.status', ['waiting', 'in_progress'])
                                    ->orWhereExists(function (Builder $subQuery) use ($user): void {
                                        $subQuery->selectRaw('1')
                                            ->from('sales')
                                            ->join('payments', 'payments.sale_id', '=', 'sales.id')
                                            ->join('customers as sale_customers', 'sale_customers.id', '=', 'sales.customer_id')
                                            ->whereColumn('sales.work_order_id', 'work_orders.id')
                                            ->where('sales.status', 'pending')
                                            ->where('payments.status', 'pending')
                                            ->where('sale_customers.central_user_id', $user->getKey());
                                    });
                            });
                        })
                        ->when($search !== '', function (Builder $query) use ($search): void {
                            $query->where(function (Builder $query) use ($search): void {
                                $query->where('work_orders.work_order_number', 'like', "%{$search}%")
                                    ->orWhere('vehicles.license_plate', 'like', "%{$search}%");
                            });
                        })
                        ->latest('work_orders.created_at')
                        ->limit(50)
                        ->get([
                            'work_orders.id',
                            'work_orders.work_order_number',
                            'work_orders.status',
                            'work_orders.complaint',
                            'work_orders.created_at',
                            'work_orders.estimated_completion_at',
                            'customers.name as customer_name',
                            'vehicles.license_plate',
                            'vehicles.brand as vehicle_brand',
                            'vehicles.model as vehicle_model',
                            'vehicles.year as vehicle_year',
                            'employees.name as mechanic_name',
                        ]);

                    $workOrderIds = $workOrders->pluck('id');
                    $servicesByOrder = collect();
                    $partsByOrder = collect();
                    $salesByOrder = collect();
                    $unpaidSalesByOrder = collect();

                    if ($workOrderIds->isNotEmpty()) {
                        $servicesByOrder = DB::table('work_order_services')
                            ->whereIn('work_order_id', $workOrderIds)
                            ->get(['work_order_id', 'service_name', 'subtotal'])
                            ->groupBy('work_order_id');
                        $partsByOrder = DB::table('work_order_parts')
                            ->whereIn('work_order_id', $workOrderIds)
                            ->get(['work_order_id', 'part_name', 'subtotal'])
                            ->groupBy('work_order_id');
                        $salesByOrder = DB::table('sales')
                            ->whereIn('work_order_id', $workOrderIds)
                            ->select('work_order_id')
                            ->selectRaw('SUM(total) as total')
                            ->groupBy('work_order_id')
                            ->get()
                            ->keyBy('work_order_id');
                        $unpaidSalesByOrder = DB::table('sales')
                            ->join('payments', 'payments.sale_id', '=', 'sales.id')
                            ->join('customers as sale_customers', 'sale_customers.id', '=', 'sales.customer_id')
                            ->whereIn('sales.work_order_id', $workOrderIds)
                            ->whereIn('sales.customer_id', $customerIds)
                            ->where('sale_customers.central_user_id', $user->getKey())
                            ->where('sales.status', 'pending')
                            ->where('payments.status', 'pending')
                            ->orderBy('sales.created_at')
                            ->get([
                                'sales.work_order_id',
                                'sales.invoice_number',
                                'sales.total',
                            ])
                            ->groupBy('work_order_id');
                    }

                    $entries = $workOrders->map(function (object $workOrder) use ($tenant, $servicesByOrder, $partsByOrder, $salesByOrder, $unpaidSalesByOrder): object {
                        $services = $servicesByOrder->get($workOrder->id, collect());
                        $parts = $partsByOrder->get($workOrder->id, collect());
                        $saleTotal = $salesByOrder->get($workOrder->id)?->total;
                        $workOrder->entry_type = 'work_order';
                        $workOrder->tenant_name = $tenant->getAttribute('tenant_name');
                        $workOrder->tenant_id = $tenant->getTenantKey();
                        $workOrder->service_summary = $services->pluck('service_name')
                            ->concat($parts->pluck('part_name'))
                            ->join(', ');
                        $workOrder->total = $saleTotal ?? ($services->sum('subtotal') + $parts->sum('subtotal'));
                        $workOrder->unpaid_payments = $unpaidSalesByOrder
                            ->get($workOrder->id, collect())
                            ->map(fn (object $sale): object => (object) [
                                'invoice_number' => $sale->invoice_number,
                                'total' => $sale->total,
                                'tenant_id' => $tenant->getTenantKey(),
                            ]);
                        $workOrder->status_label = match ($workOrder->status) {
                            'waiting' => 'Menunggu antrean',
                            'in_progress' => 'Sedang dikerjakan',
                            'completed' => 'Selesai',
                            'cancelled' => 'Dibatalkan',
                            default => ucfirst(str_replace('_', ' ', $workOrder->status)),
                        };

                        return $workOrder;
                    });

                    if (! $includeStandaloneSales) {
                        return $entries;
                    }

                    $sales = DB::table('sales')
                        ->leftJoin('payments', 'payments.sale_id', '=', 'sales.id')
                        ->leftJoin('customers as sale_customers', 'sale_customers.id', '=', 'sales.customer_id')
                        ->whereIn('sales.customer_id', $customerIds)
                        ->whereNull('sales.work_order_id')
                        ->latest('sales.sold_at')
                        ->latest('sales.created_at')
                        ->limit(50)
                        ->get([
                            'sales.id',
                            'sales.customer_id',
                            'sales.invoice_number',
                            'sales.status',
                            'sales.total',
                            'sales.sold_at',
                            'sales.created_at',
                            'payments.status as payment_status',
                            'payments.payment_method',
                            'sale_customers.central_user_id',
                        ]);
                    $saleItems = DB::table('sale_items')
                        ->whereIn('sale_id', $sales->pluck('id'))
                        ->get(['sale_id', 'item_name'])
                        ->groupBy('sale_id');

                    $transactions = $sales->map(function (object $sale) use ($tenant, $saleItems, $user): object {
                        $sale->entry_type = 'sale';
                        $sale->tenant_name = $tenant->getAttribute('tenant_name');
                        $sale->tenant_id = $tenant->getTenantKey();
                        $sale->work_order_number = $sale->invoice_number;
                        $sale->service_summary = $saleItems->get($sale->id, collect())->pluck('item_name')->join(', ');
                        $sale->created_at = $sale->sold_at ?? $sale->created_at;
                        $sale->can_pay = $sale->status === 'pending'
                            && $sale->payment_status === 'pending'
                            && (int) $sale->central_user_id === (int) $user->getKey();
                        $sale->status_label = $sale->payment_status === 'completed'
                            ? 'Lunas'
                            : match ($sale->status) {
                            'completed' => 'Transaksi selesai',
                            'pending' => 'Menunggu pembayaran',
                            'cancelled' => 'Transaksi dibatalkan',
                            default => ucfirst(str_replace('_', ' ', $sale->status)),
                        };

                        return $sale;
                    });

                    return $entries->concat($transactions);
                });
            })
            ->sortByDesc('created_at')
            ->take(50)
            ->values();
    }

    private function customerEmail(?string $email): ?string
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with(mb_strtolower((string) $email), '@accounts.amahay.invalid')) {
            return null;
        }

        return mb_strtolower($email);
    }

    /**
     * @param  list<string>  $phoneCandidates
     * @return Collection<int, int>
     */
    private function customerIds(User $user, ?string $email, array $phoneCandidates): Collection
    {
        return DB::table('customers')
            ->where(function (Builder $query) use ($user, $email, $phoneCandidates): void {
                $query->where('central_user_id', $user->getKey())
                    ->orWhere(function (Builder $query) use ($email, $phoneCandidates): void {
                        $query->whereNull('central_user_id')
                            ->where(function (Builder $query) use ($email, $phoneCandidates): void {
                                if ($email !== null) {
                                    $query->whereRaw('LOWER(email) = ?', [$email]);
                                } elseif ($phoneCandidates !== []) {
                                    $this->wherePhoneMatches($query, $phoneCandidates);
                                } else {
                                    $query->whereRaw('1 = 0');
                                }
                            });
                    });
            })
            ->pluck('id');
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
    private function wherePhoneMatches(Builder $query, array $phoneCandidates): void
    {
        $phoneDigits = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
        $placeholders = implode(', ', array_fill(0, count($phoneCandidates), '?'));

        $query->whereRaw("{$phoneDigits} IN ({$placeholders})", $phoneCandidates);
    }
}
