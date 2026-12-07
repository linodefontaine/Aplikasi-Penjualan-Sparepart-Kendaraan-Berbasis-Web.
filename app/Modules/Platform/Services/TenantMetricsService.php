<?php

namespace App\Modules\Platform\Services;

use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PDOException;

class TenantMetricsService
{
    public function monthlySummary(TenantPackageCatalog $packageCatalog): array
    {
        $periodStart = CarbonImmutable::now()->startOfMonth();
        $nextPeriodStart = $periodStart->addMonth();
        $plans = $packageCatalog->all(false);
        $tenants = Tenant::query()->with(['domains', 'owner'])->latest()->get();
        $activeTenants = $tenants->filter(fn (Tenant $tenant): bool => $tenant->isActive());
        $rows = [];
        $unavailableTenantNames = [];

        foreach ($activeTenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                $metrics = [
                    'revenue' => (float) DB::table('sales')
                        ->where('status', 'completed')
                        ->where('sold_at', '>=', $periodStart)
                        ->where('sold_at', '<', $nextPeriodStart)
                        ->sum('total'),
                    'invoice_count' => DB::table('sales')
                        ->where('status', 'completed')
                        ->where('sold_at', '>=', $periodStart)
                        ->where('sold_at', '<', $nextPeriodStart)
                        ->count(),
                    'work_order_count' => DB::table('work_orders')
                        ->where('created_at', '>=', $periodStart)
                        ->where('created_at', '<', $nextPeriodStart)
                        ->count(),
                    'recent_work_orders' => DB::table('work_orders')
                        ->where('created_at', '>=', $periodStart)
                        ->where('created_at', '<', $nextPeriodStart)
                        ->latest('created_at')
                        ->limit(3)
                        ->pluck('work_order_number'),
                ];
            } catch (QueryException|PDOException $exception) {
                report($exception);
                $unavailableTenantNames[] = (string) $tenant->getAttribute('tenant_name');

                continue;
            } finally {
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
            }

            $rows[] = [
                'tenant' => $tenant,
                ...$metrics,
            ];
        }

        return [
            'tenantCount' => $tenants->count(),
            'activeTenantCount' => $activeTenants->count(),
            'monthlyRevenue' => collect($rows)->sum('revenue'),
            'monthlyInvoiceCount' => collect($rows)->sum('invoice_count'),
            'monthlyWorkOrderCount' => collect($rows)->sum('work_order_count'),
            'estimatedMonthlySubscriptions' => $activeTenants->sum(
                fn (Tenant $tenant): int => $plans[(string) $tenant->getAttribute('package')]['amount'] ?? 0,
            ),
            'monthLabel' => $periodStart->locale('id')->translatedFormat('F Y'),
            'unavailableTenantNames' => $unavailableTenantNames,
            'availableDatabaseCount' => count($rows),
            'recentTenants' => $tenants->take(3),
            'tenantReportRows' => collect($rows)->sortByDesc('revenue')->values(),
        ];
    }

    /**
     * @return array{
     *     totalVehicles: int,
     *     completedTransactions: int,
     *     completedPayments: int,
     *     sparePartsSold: float,
     *     revenue: float,
     *     totalWorkOrders: int,
     *     tenantCount: int,
     *     activeWorkshopCount: int,
     *     activeTenantCount: int,
     *     availableTenantCount: int,
     *     unavailableTenantCount: int,
     *     weeklyActivity: list<array{date: string, label: string, workOrders: int, completedPayments: int, activity: int}>,
     *     description: string
     * }
     */
    public function landingPageStatistics(): array
    {
        return Cache::remember('landing_stats', 60, function (): array {
            $tenants = Tenant::query()->get();
            $activeTenants = $tenants->filter(fn (Tenant $tenant): bool => $tenant->isActive());
            $today = CarbonImmutable::today();
            $start = $today->subDays(6)->startOfDay();
            $end = $today->addDay()->startOfDay();
            $weeklyActivity = collect(range(6, 0))
                ->mapWithKeys(function (int $daysAgo) use ($today): array {
                    $date = $today->subDays($daysAgo);

                    return [$date->toDateString() => [
                        'date' => $date->toDateString(),
                        'label' => $date->locale('id')->translatedFormat('D'),
                        'workOrders' => 0,
                        'completedPayments' => 0,
                        'activity' => 0,
                    ]];
                });
            $totals = [
                'totalVehicles' => 0,
                'completedTransactions' => 0,
                'completedPayments' => 0,
                'sparePartsSold' => 0.0,
                'revenue' => 0.0,
                'totalWorkOrders' => 0,
            ];
            $availableTenantCount = 0;
            $unavailableTenantCount = 0;

            foreach ($activeTenants as $tenant) {
                try {
                    tenancy()->initialize($tenant);

                    $workOrdersByDay = DB::table('work_orders')
                        ->where('created_at', '>=', $start)
                        ->where('created_at', '<', $end)
                        ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as total')
                        ->groupByRaw('DATE(created_at)')
                        ->pluck('total', 'activity_date');
                    $paymentsByDay = DB::table('payments')
                        ->where('status', 'completed')
                        ->whereRaw('COALESCE(paid_at, updated_at) >= ? AND COALESCE(paid_at, updated_at) < ?', [$start, $end])
                        ->selectRaw('DATE(COALESCE(paid_at, updated_at)) as activity_date, COUNT(*) as total')
                        ->groupByRaw('DATE(COALESCE(paid_at, updated_at))')
                        ->pluck('total', 'activity_date');
                    $statistics = [
                        'totalVehicles' => DB::table('vehicles')->count(),
                        'completedTransactions' => DB::table('sales')
                            ->where('status', 'completed')
                            ->count(),
                        'completedPayments' => DB::table('payments')
                            ->where('status', 'completed')
                            ->count(),
                        'totalWorkOrders' => DB::table('work_orders')->count(),
                        'sparePartsSold' => (float) DB::table('sale_items')
                            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                            ->where('sales.status', 'completed')
                            ->whereNotNull('sale_items.spare_part_id')
                            ->sum('sale_items.quantity'),
                        'revenue' => (float) DB::table('sales')
                            ->where('status', 'completed')
                            ->sum('total'),
                    ];
                } catch (QueryException|PDOException $exception) {
                    report($exception);
                    $unavailableTenantCount++;

                    continue;
                } finally {
                    if (tenancy()->initialized) {
                        tenancy()->end();
                    }
                }

                $availableTenantCount++;
                $totals['completedPayments'] += (int) $statistics['completedPayments'];
                $totals['totalWorkOrders'] += (int) $statistics['totalWorkOrders'];
                $totals['totalVehicles'] += (int) $statistics['totalVehicles'];
                $totals['completedTransactions'] += (int) $statistics['completedTransactions'];
                $totals['sparePartsSold'] += $statistics['sparePartsSold'];
                $totals['revenue'] += $statistics['revenue'];

                foreach ($weeklyActivity as $date => $activity) {
                    $workOrders = $activity['workOrders'] + (int) ($workOrdersByDay[$date] ?? 0);
                    $completedPayments = $activity['completedPayments'] + (int) ($paymentsByDay[$date] ?? 0);
                    $weeklyActivity[$date] = [
                        ...$activity,
                        'workOrders' => $workOrders,
                        'completedPayments' => $completedPayments,
                        'activity' => $workOrders + $completedPayments,
                    ];
                }
            }

            $tenantCount = $tenants->count();
            $description = match (true) {
                $tenantCount === 0 => 'Belum ada tenant terdaftar; statistik dimulai dari 0.',
                $unavailableTenantCount > 0 => sprintf(
                    'Data aktual mencakup %d dari %d tenant terdaftar; database %d tenant belum dapat dibaca.',
                    $availableTenantCount,
                    $tenantCount,
                    $unavailableTenantCount,
                ),
                default => sprintf('Akumulasi dari %d tenant terdaftar.', $tenantCount),
            };

            return [
                ...$totals,
                'tenantCount' => $tenantCount,
                'activeWorkshopCount' => $activeTenants->count(),
                'activeTenantCount' => $activeTenants->count(),
                'weeklyActivity' => $weeklyActivity->values()->all(),
                'availableTenantCount' => $availableTenantCount,
                'unavailableTenantCount' => $unavailableTenantCount,
                'description' => $description,
            ];
        });
    }

    public function packageDistribution(TenantPackageCatalog $packageCatalog): array
    {
        $tenants = Tenant::query()->get();
        $distribution = [];

        foreach ($packageCatalog->all(false) as $package => $plan) {
            $packageTenants = $tenants->filter(
                fn (Tenant $tenant): bool => $tenant->getAttribute('package') === $package,
            );
            $activeTenants = $packageTenants->filter(fn (Tenant $tenant): bool => $tenant->isActive());
            $activeTenantIds = $activeTenants->map(fn (Tenant $tenant): string => (string) $tenant->getTenantKey());

            $distribution[$package] = [
                'package' => $package,
                'label' => $plan['name'],
                'active_tenant_count' => $activeTenants->count(),
                'inactive_tenant_count' => $packageTenants->count() - $activeTenants->count(),
                'active_user_count' => User::query()
                    ->whereIn('tenant_id', $activeTenantIds)
                    ->whereIn('role', ['Owner', 'Kasir', 'Mekanik'])
                    ->count(),
                'unit_price' => $plan['amount'],
                'estimated_monthly_value' => $activeTenants->count() * $plan['amount'],
            ];
        }

        return $distribution;
    }
}
