<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class LandingPageStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('landing_stats');
    }

    protected function tearDown(): void
    {
        Cache::forget('landing_stats');

        parent::tearDown();
    }

    public function test_landing_page_displays_zero_statistics_when_no_tenants_exist(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Belum ada tenant terdaftar; statistik dimulai dari 0.')
            ->assertSeeTextInOrder([
                'Total Kendaraan',
                '0',
                'Transaksi Selesai',
                '0',
                'Sparepart Terjual',
                '0',
                'Pendapatan',
                'Rp 0',
            ])
            ->assertDontSee('Data aktual belum tersedia')
            ->assertSee('Bengkel Mitra Aktif')
            ->assertSee('Servis & Antrean')
            ->assertSee('Transaksi Selesai')
            ->assertSee('Data Live Platform AMAHAY')
            ->assertDontSee('Ilustrasi')
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['totalVehicles'] === 0
                && $statistics['completedTransactions'] === 0
                && $statistics['completedPayments'] === 0
                && $statistics['totalWorkOrders'] === 0
                && $statistics['activeWorkshopCount'] === 0
                && count($statistics['weeklyActivity']) === 7
                && $statistics['description'] === 'Belum ada tenant terdaftar; statistik dimulai dari 0.');
    }

    public function test_landing_page_displays_zero_statistics_for_an_empty_tenant_database(): void
    {
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Tanpa Data',
            'package' => 'starter',
        ]);

        try {
            $this->get(route('home'))
                ->assertOk()
                ->assertSeeTextInOrder([
                    'Total Kendaraan',
                    '0',
                    'Transaksi Selesai',
                    '0',
                    'Sparepart Terjual',
                    '0',
                    'Pendapatan',
                    'Rp 0',
                ])
                ->assertSee('Akumulasi dari 1 tenant terdaftar.')
                ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['tenantCount'] === 1
                    && $statistics['activeWorkshopCount'] === 1
                    && $statistics['availableTenantCount'] === 1
                    && $statistics['unavailableTenantCount'] === 0
                    && count($statistics['weeklyActivity']) === 7
                    && $statistics['description'] === 'Akumulasi dari 1 tenant terdaftar.');
        } finally {
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_landing_page_aggregates_completed_transaction_statistics_across_tenants(): void
    {
        $firstTenant = Tenant::create([
            'tenant_name' => 'Bengkel Statistik Satu',
            'package' => 'starter',
        ]);
        $secondTenant = Tenant::create([
            'tenant_name' => 'Bengkel Statistik Dua',
            'package' => 'pro',
        ]);

        try {
            $this->seedTenantData($firstTenant, 2, [
                ['status' => 'completed', 'total' => 125000, 'sparePartsSold' => 3],
                ['status' => 'cancelled', 'total' => 75000, 'sparePartsSold' => 5],
            ]);
            $this->seedTenantData($secondTenant, 1, [
                ['status' => 'completed', 'total' => 200000, 'sparePartsSold' => 4],
                ['status' => 'pending', 'total' => 100000, 'sparePartsSold' => 100],
            ]);

            $this->get(route('home'))
                ->assertOk()
                ->assertSeeTextInOrder([
                    'Total Kendaraan',
                    '3',
                    'Transaksi Selesai',
                    '2',
                    'Sparepart Terjual',
                    '7',
                    'Pendapatan',
                    'Rp 325.000',
                ])
                ->assertSee('Akumulasi dari 2 tenant terdaftar.')
                ->assertDontSee('Data aktual belum tersedia')
                ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['totalVehicles'] === 3
                    && $statistics['completedTransactions'] === 2
                    && $statistics['completedPayments'] === 2
                    && $statistics['sparePartsSold'] === 7.0
                    && $statistics['revenue'] === 325000.0
                    && $statistics['tenantCount'] === 2
                    && $statistics['activeWorkshopCount'] === 2
                    && $statistics['availableTenantCount'] === 2
                    && $statistics['unavailableTenantCount'] === 0
                    && $statistics['description'] === 'Akumulasi dari 2 tenant terdaftar.');
        } finally {
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            DB::purge('tenant');
            $firstTenant->delete();
            $secondTenant->delete();
        }
    }

    public function test_dashboard_preview_aggregates_live_activity_from_active_tenants_for_seven_days(): void
    {
        $firstActiveTenant = Tenant::create([
            'tenant_name' => 'Bengkel Aktif Live Satu',
            'package' => 'starter',
            'status' => 'active',
        ]);
        $secondActiveTenant = Tenant::create([
            'tenant_name' => 'Bengkel Aktif Live Dua',
            'package' => 'pro',
            'status' => 'active',
        ]);
        $inactiveTenant = Tenant::create([
            'tenant_name' => 'Bengkel Belum Aktif',
            'package' => 'pro',
            'status' => 'pending_payment',
        ]);

        try {
            $this->seedTenantData($firstActiveTenant, 1, [
                ['status' => 'completed', 'total' => 125000, 'sparePartsSold' => 1],
            ]);
            $firstActiveTenant->run(function (): void {
                $customerId = (int) DB::table('customers')->value('id');
                $vehicleId = (int) DB::table('vehicles')->value('id');
                $now = now();

                DB::table('work_orders')->insert([
                    [
                        'work_order_number' => 'WO-LIVE-TODAY',
                        'customer_id' => $customerId,
                        'vehicle_id' => $vehicleId,
                        'status' => 'waiting',
                        'complaint' => 'Servis hari ini',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'work_order_number' => 'WO-LIVE-OLD',
                        'customer_id' => $customerId,
                        'vehicle_id' => $vehicleId,
                        'status' => 'completed',
                        'complaint' => 'Servis lama',
                        'created_at' => $now->copy()->subDays(8),
                        'updated_at' => $now->copy()->subDays(8),
                    ],
                ]);
            });
            $this->seedTenantData($secondActiveTenant, 1, [
                ['status' => 'completed', 'total' => 200000, 'sparePartsSold' => 2],
            ]);
            $secondActiveTenant->run(function (): void {
                $customerId = (int) DB::table('customers')->value('id');
                $vehicleId = (int) DB::table('vehicles')->value('id');
                $now = now();

                DB::table('work_orders')->insert([
                    'work_order_number' => 'WO-LIVE-SECOND-TENANT',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'waiting',
                    'complaint' => 'Servis hari ini di tenant kedua',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
            $this->seedTenantData($inactiveTenant, 1, [
                ['status' => 'completed', 'total' => 300000, 'sparePartsSold' => 2],
            ]);

            $this->get(route('home'))
                ->assertOk()
                ->assertViewHas('statistics', function (array $statistics): bool {
                    $today = collect($statistics['weeklyActivity'])->last();

                    return $statistics['activeWorkshopCount'] === 2
                        && $statistics['totalVehicles'] === 2
                        && $statistics['totalWorkOrders'] === 3
                        && $statistics['completedPayments'] === 2
                        && count($statistics['weeklyActivity']) === 7
                        && $today['workOrders'] === 2
                        && $today['completedPayments'] === 2
                        && $today['activity'] === 4;
                });

            $this->assertTrue(Cache::has('landing_stats'));
        } finally {
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            DB::purge('tenant');
            $firstActiveTenant->delete();
            $secondActiveTenant->delete();
            $inactiveTenant->delete();
        }
    }

    /**
     * @param  list<array{status: string, total: int, sparePartsSold: int}>  $sales
     */
    private function seedTenantData(Tenant $tenant, int $vehicleCount, array $sales): void
    {
        $tenantSlug = Str::slug($tenant->getAttribute('tenant_name'));

        $tenant->run(function () use ($tenantSlug, $vehicleCount, $sales): void {
            $now = now();
            $customerId = DB::table('customers')->insertGetId([
                'name' => 'Pelanggan '.$tenantSlug,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            for ($index = 1; $index <= $vehicleCount; $index++) {
                DB::table('vehicles')->insert([
                    'customer_id' => $customerId,
                    'license_plate' => strtoupper($tenantSlug.'-'.$index),
                    'brand' => 'Honda',
                    'model' => 'Beat',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $sparePartId = DB::table('spare_parts')->insertGetId([
                'sku' => strtoupper($tenantSlug.'-PART'),
                'name' => 'Kampas Rem '.$tenantSlug,
                'price' => 50000,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($sales as $index => $sale) {
                $saleId = DB::table('sales')->insertGetId([
                    'invoice_number' => strtoupper('INV-'.$tenantSlug.'-'.$index),
                    'status' => $sale['status'],
                    'total' => $sale['total'],
                    'sold_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('payments')->insert([
                    'sale_id' => $saleId,
                    'payment_method' => 'cash',
                    'amount' => $sale['total'],
                    'status' => $sale['status'],
                    'paid_at' => $sale['status'] === 'completed' ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('sale_items')->insert([
                    'sale_id' => $saleId,
                    'spare_part_id' => $sparePartId,
                    'item_name' => 'Kampas Rem '.$tenantSlug,
                    'sku' => strtoupper($tenantSlug.'-PART'),
                    'quantity' => $sale['sparePartsSold'],
                    'unit_price' => 50000,
                    'subtotal' => $sale['sparePartsSold'] * 50000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }
}
