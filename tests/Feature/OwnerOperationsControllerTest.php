<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerOperationsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_pages_show_only_records_from_the_current_tenant_database(): void
    {
        $this->freezeTime();

        $firstTenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Data',
            'subdomain' => 'bengkel-operations-data',
            'package' => 'starter',
        ], 'Pemilik Data', '081298765410');

        $firstOwner = auth()->user();

        try {
            $firstTenant->run(function (): void {
                $now = now();
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Bengkel Data',
                    'phone' => '081234567890',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'B 1234 TEST',
                    'brand' => 'Honda',
                    'model' => 'Vario',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $mechanicId = DB::table('employees')->insertGetId([
                    'name' => 'Mekanik Bengkel Data',
                    'position' => 'Mekanik',
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('spare_parts')->insert([
                    'sku' => 'DATA-PART-001',
                    'name' => 'Kampas Rem Bengkel Data',
                    'stock' => 3,
                    'price' => 75000,
                    'category' => 'Rem',
                    'unit' => 'set',
                    'minimum_stock' => 4,
                    'location' => 'Rak A1',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('service_catalog')->insert([
                    'service_code' => 'DATA-SERVICE-001',
                    'name' => 'Servis Bengkel Data',
                    'price' => 100000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('work_orders')->insert([
                    'work_order_number' => 'WO-DATA-001',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'mechanic_id' => $mechanicId,
                    'status' => 'waiting',
                    'complaint' => 'Rem berbunyi',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('sales')->insert([
                    'invoice_number' => 'INV-DATA-001',
                    'customer_id' => $customerId,
                    'status' => 'completed',
                    'total' => 175000,
                    'sold_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('service_reminders')->insert([
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'due_date' => $now->toDateString(),
                    'status' => 'pending',
                    'message' => 'Pengingat Bengkel Data',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

            $this->actingAs($firstOwner);
            $this->get(route('owner.antrean'))
                ->assertOk()
                ->assertSee('WO-DATA-001')
                ->assertSee('Pelanggan Bengkel Data')
                ->assertSee('1');
            $this->get(route('owner.kasir'))
                ->assertOk()
                ->assertSee('Kampas Rem Bengkel Data')
                ->assertSee('Servis Bengkel Data')
                ->assertSee('INV-DATA-001');
            $this->get(route('owner.stok'))
                ->assertOk()
                ->assertSee('Kampas Rem Bengkel Data')
                ->assertSee('Rp 75.000');
            $this->get(route('owner.mekanik'))
                ->assertOk()
                ->assertSee('Pelanggan Bengkel Data')
                ->assertSee('Mekanik Bengkel Data');
            $this->get(route('owner.pengingat'))
                ->assertOk()
                ->assertSee('Pelanggan Bengkel Data')
                ->assertSee('Pengingat Bengkel Data');

            $this->post(route('logout'))->assertRedirect();
            $secondTenant = $this->createTenantForMainAccount([
                'tenant_name' => 'Bengkel Kosong',
                'subdomain' => 'bengkel-operations-kosong',
                'package' => 'starter',
            ], 'Pemilik Kosong', '081298765411');

            $this->get(route('owner.antrean'))
                ->assertOk()
                ->assertSee('Belum ada antrean servis.')
                ->assertDontSee('WO-DATA-001');
            $this->get(route('owner.kasir'))
                ->assertOk()
                ->assertSee('Belum ada sparepart aktif di bengkel ini.')
                ->assertSee('Belum ada jasa aktif di bengkel ini.')
                ->assertSee('Belum ada transaksi di bengkel ini.')
                ->assertDontSee('INV-DATA-001');
            $this->get(route('owner.stok'))
                ->assertOk()
                ->assertSee('Belum ada data sparepart di bengkel ini.')
                ->assertDontSee('Kampas Rem Bengkel Data');
            $this->get(route('owner.mekanik'))
                ->assertOk()
                ->assertSee('Belum ada data pelanggan di bengkel ini.')
                ->assertSee('Belum ada data mekanik aktif di bengkel ini.')
                ->assertDontSee('Pelanggan Bengkel Data');
            $this->get(route('owner.pengingat'))
                ->assertOk()
                ->assertSee('Belum ada pengingat servis di bengkel ini.')
                ->assertDontSee('Pengingat Bengkel Data');
        } finally {
            $firstTenant->delete();
            if (isset($secondTenant)) {
                $secondTenant->delete();
            }
        }
    }

    public function test_owner_can_add_and_adjust_sparepart_stock_with_audit_movements(): void
    {
        Storage::fake('public');
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Mutasi Stok',
            'subdomain' => 'bengkel-mutasi-stok',
            'package' => 'starter',
        ], 'Pemilik Stok', '081298765412');

        try {
            $this->post(route('owner.stok.store'), [
                'sku' => 'part-001',
                'name' => 'Kampas Rem',
                'stock' => 5,
                'purchase_price' => 50000,
                'price' => 85000,
                'category' => 'Rem',
                'unit' => 'set',
                'minimum_stock' => 2,
                'location' => 'Rak A1',
                'image' => UploadedFile::fake()->image('kampas-rem.png'),
            ])->assertRedirect(route('owner.stok'));

            $this->get(route('owner.stok'))
                ->assertOk()
                ->assertSee('Rp 50.000')
                ->assertSee('Rp 85.000');

            $partId = $tenant->run(fn (): int => (int) DB::table('spare_parts')
                ->where('sku', 'PART-001')
                ->value('id'));
            $firstImagePath = $tenant->run(fn (): string => (string) DB::table('spare_parts')
                ->where('id', $partId)
                ->value('image_path'));
            Storage::disk('public')->assertExists($firstImagePath);

            $this->put(route('owner.stok.update', $partId), [
                'sku' => 'PART-001',
                'name' => 'Kampas Rem Depan',
                'purchase_price' => 50000,
                'price' => 90000,
                'category' => 'Rem',
                'unit' => 'set',
                'minimum_stock' => 2,
                'location' => 'Rak A2',
                'image' => UploadedFile::fake()->image('kampas-rem-baru.png'),
            ])->assertRedirect(route('owner.stok'));

            $updatedImagePath = $tenant->run(function () use ($partId): string {
                $part = DB::table('spare_parts')->where('id', $partId)->first();
                $this->assertSame('Kampas Rem Depan', $part->name);

                return (string) $part->image_path;
            });
            $this->assertNotSame($firstImagePath, $updatedImagePath);
            Storage::disk('public')->assertMissing($firstImagePath);
            Storage::disk('public')->assertExists($updatedImagePath);

            $this->patch(route('owner.stok.adjust', $partId), [
                'adjustment' => -2,
                'notes' => 'Terjual langsung',
            ])->assertRedirect(route('owner.stok'));

            $tenant->run(function () use ($partId): void {
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $partId,
                    'sku' => 'PART-001',
                    'stock' => 3,
                    'purchase_price' => 50000,
                    'name' => 'Kampas Rem Depan',
                ]);
                $this->assertDatabaseHas('inventory_movements', [
                    'spare_part_id' => $partId,
                    'movement_type' => 'initial_stock',
                    'quantity' => 5,
                    'stock_before' => 0,
                    'stock_after' => 5,
                ]);
                $this->assertDatabaseHas('inventory_movements', [
                    'spare_part_id' => $partId,
                    'movement_type' => 'stock_out',
                    'quantity' => 2,
                    'stock_before' => 5,
                    'stock_after' => 3,
                    'notes' => 'Terjual langsung',
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_stock_adjustment_rejects_negative_results_and_cashiers_cannot_manage_inventory(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Batas Stok',
            'subdomain' => 'bengkel-batas-stok',
            'package' => 'starter',
        ], 'Pemilik Batas Stok', '081298765413');
        $cashier = User::factory()->create([
            'role' => 'Kasir',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $partId = $tenant->run(fn (): int => DB::table('spare_parts')->insertGetId([
                'sku' => 'PART-LIMIT',
                'name' => 'Oli Mesin',
                'stock' => 1,
                'price' => 50000,
                'category' => 'Oli',
                'unit' => 'botol',
                'minimum_stock' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $this->patch(route('owner.stok.adjust', $partId), [
                'adjustment' => -2,
            ])->assertSessionHasErrors('adjustment');

            $tenant->run(function () use ($partId): void {
                $this->assertDatabaseHas('spare_parts', ['id' => $partId, 'stock' => 1]);
                $this->assertDatabaseCount('inventory_movements', 0);
            });

            $this->actingAs($cashier)
                ->post(route('owner.stok.store'), [
                    'sku' => 'PART-002',
                    'name' => 'Busi',
                    'stock' => 4,
                    'price' => 25000,
                    'unit' => 'pcs',
                    'minimum_stock' => 1,
                ])
                ->assertForbidden();

            $tenant->run(function (): void {
                $this->assertDatabaseCount('spare_parts', 1);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_owner_can_upload_a_workshop_banner_to_public_storage(): void
    {
        Storage::fake('public');
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Banner',
            'subdomain' => 'bengkel-banner',
            'package' => 'starter',
        ], 'Pemilik Banner', '081298765413');

        try {
            $this->put(route('owner.settings.update'), [
                'address' => 'Jalan Merdeka 10',
                'payment_methods' => ['cash'],
                'payment_instructions' => ['cash' => 'Bayar di kasir'],
                'fulfillment_modes' => ['pickup'],
                'banner' => UploadedFile::fake()->image('bengkel.png'),
            ])->assertRedirect(route('owner.settings'));

            $tenant->refresh();
            $this->assertStringStartsWith('bengkels/', $tenant->getAttribute('banner_path'));
            Storage::disk('public')->assertExists($tenant->getAttribute('banner_path'));
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_mechanic_can_move_a_work_order_through_valid_status_transitions(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Status Antrean',
            'subdomain' => 'bengkel-status-antrean',
            'package' => 'starter',
        ], 'Pemilik Antrean', '081298765414');
        $mechanic = User::factory()->create([
            'role' => 'Mekanik',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $workOrderId = $tenant->run(function (): int {
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Antrean',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'B 1111 ABC',
                    'brand' => 'Honda',
                    'model' => 'Vario',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $serviceId = DB::table('service_catalog')->insertGetId([
                    'service_code' => 'STATUS-SERVICE-001',
                    'name' => 'Ganti Oli',
                    'price' => 45000,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $partId = DB::table('spare_parts')->insertGetId([
                    'sku' => 'STATUS-PART-001',
                    'name' => 'Oli Motor',
                    'stock' => 3,
                    'price' => 20000,
                    'unit' => 'botol',
                    'minimum_stock' => 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $workOrderId = DB::table('work_orders')->insertGetId([
                    'work_order_number' => 'WO-STATUS-001',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'waiting',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('work_order_parts')->insert([
                    'work_order_id' => $workOrderId,
                    'spare_part_id' => $partId,
                    'sku' => 'STATUS-PART-001',
                    'part_name' => 'Oli Motor',
                    'quantity' => 1,
                    'unit_price' => 20000,
                    'subtotal' => 20000,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('work_order_services')->insert([
                    'work_order_id' => $workOrderId,
                    'service_id' => $serviceId,
                    'service_name' => 'Ganti Oli',
                    'quantity' => 1,
                    'unit_price' => 45000,
                    'subtotal' => 45000,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $workOrderId;
            });

            $this->patch(route('owner.antrean.status', $workOrderId), ['status' => 'completed'])
                ->assertSessionHasErrors('status');
            $tenant->run(function () use ($workOrderId): void {
                $this->assertDatabaseHas('work_orders', [
                    'id' => $workOrderId,
                    'status' => 'waiting',
                ]);
            });

            $this->actingAs($mechanic)
                ->patch(route('owner.antrean.status', $workOrderId), ['status' => 'in_progress'])
                ->assertRedirect(route('owner.antrean'));
            $tenant->run(function () use ($workOrderId): void {
                $this->assertDatabaseHas('work_orders', [
                    'id' => $workOrderId,
                    'status' => 'in_progress',
                ]);
            });

            $this->patch(route('owner.antrean.status', $workOrderId), ['status' => 'completed'])
                ->assertRedirect(route('owner.antrean'));
            $tenant->run(function () use ($workOrderId): void {
                $this->assertDatabaseHas('work_orders', [
                    'id' => $workOrderId,
                    'status' => 'completed',
                ]);
                $this->assertNotNull(DB::table('work_orders')->where('id', $workOrderId)->value('started_at'));
                $this->assertNotNull(DB::table('work_orders')->where('id', $workOrderId)->value('completed_at'));
                $sale = DB::table('sales')->where('work_order_id', $workOrderId)->first();
                $this->assertNotNull($sale);
                $this->assertSame('pending', $sale->status);
                $this->assertSame(65000.0, (float) $sale->total);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $sale->id,
                    'payment_method' => 'qris',
                    'amount' => 65000,
                    'status' => 'pending',
                ]);
                $this->assertDatabaseHas('sale_items', [
                    'sale_id' => $sale->id,
                    'item_name' => 'Ganti Oli',
                    'subtotal' => 45000,
                ]);
                $this->assertDatabaseHas('sale_items', [
                    'sale_id' => $sale->id,
                    'item_name' => 'Oli Motor',
                    'subtotal' => 20000,
                ]);
                DB::transaction(function () use ($workOrderId): void {
                    app(\App\Modules\Workshop\Services\WorkOrderInvoiceService::class)
                        ->createPendingInvoice($workOrderId);
                });
                $this->assertDatabaseCount('sales', 1);
                $this->assertDatabaseCount('payments', 1);
                $this->assertDatabaseCount('sale_items', 2);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_cashier_can_settle_a_completed_work_order_invoice_from_the_pos(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Tagihan Kasir',
            'subdomain' => 'bengkel-tagihan-kasir',
            'package' => 'starter',
        ], 'Pemilik Tagihan', '081298765415');

        try {
            $workOrderId = $tenant->run(function (): int {
                $now = now();
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Tagihan',
                    'central_user_id' => auth()->id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'B 2222 INV',
                    'brand' => 'Honda',
                    'model' => 'Vario',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $serviceId = DB::table('service_catalog')->insertGetId([
                    'service_code' => 'WO-INVOICE-SERVICE',
                    'name' => 'Servis Berkala',
                    'price' => 100000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $partId = DB::table('spare_parts')->insertGetId([
                    'sku' => 'WO-INVOICE-PART',
                    'name' => 'Oli Mesin',
                    'stock' => 5,
                    'price' => 50000,
                    'unit' => 'botol',
                    'minimum_stock' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $workOrderId = DB::table('work_orders')->insertGetId([
                    'work_order_number' => 'WO-KASIR-PENDING',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'in_progress',
                    'complaint' => 'Servis berkala',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('work_order_services')->insert([
                    'work_order_id' => $workOrderId,
                    'service_id' => $serviceId,
                    'service_name' => 'Servis Berkala',
                    'quantity' => 1,
                    'unit_price' => 100000,
                    'subtotal' => 100000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('work_order_parts')->insert([
                    'work_order_id' => $workOrderId,
                    'spare_part_id' => $partId,
                    'sku' => 'WO-INVOICE-PART',
                    'part_name' => 'Oli Mesin',
                    'quantity' => 1,
                    'unit_price' => 50000,
                    'subtotal' => 50000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return $workOrderId;
            });

            $this->patch(route('owner.antrean.status', $workOrderId), ['status' => 'completed'])
                ->assertRedirect(route('owner.antrean'));
            $sale = $tenant->run(fn (): object => DB::table('sales')->where('work_order_id', $workOrderId)->first());

            $this->get(route('owner.kasir'))
                ->assertOk()
                ->assertSee('Tagihan Menunggu Pembayaran')
                ->assertSee($sale->invoice_number)
                ->assertSee('Work Order WO-KASIR-PENDING');

            $this->post(route('owner.kasir.pending-payment.confirm', ['sale' => $sale->id]))
                ->assertRedirect(route('owner.kasir'))
                ->assertSessionHas('success', 'Pembayaran diterima dan transaksi telah dilunasi.');

            $tenant->run(function () use ($sale): void {
                $this->assertDatabaseHas('sales', [
                    'id' => $sale->id,
                    'status' => 'completed',
                    'amount_paid' => 150000,
                ]);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $sale->id,
                    'status' => 'completed',
                ]);
                $this->assertDatabaseHas('spare_parts', [
                    'sku' => 'WO-INVOICE-PART',
                    'stock' => 4,
                ]);
                $this->assertDatabaseHas('inventory_movements', [
                    'reference_type' => 'sale',
                    'reference_id' => $sale->id,
                    'movement_type' => 'sale',
                    'quantity' => 1,
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_cashier_can_record_a_sale_and_stock_is_deducted_atomically(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Kasir',
            'subdomain' => 'bengkel-kasir',
            'package' => 'starter',
        ], 'Pemilik Kasir', '081298765415');
        $cashier = User::factory()->create([
            'role' => 'Kasir',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $catalog = $tenant->run(function (): array {
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan POS',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $partId = DB::table('spare_parts')->insertGetId([
                    'sku' => 'POS-PART-001',
                    'name' => 'Oli Mesin',
                    'stock' => 5,
                    'price' => 50000,
                    'category' => 'Oli',
                    'unit' => 'botol',
                    'minimum_stock' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $serviceId = DB::table('service_catalog')->insertGetId([
                    'service_code' => 'POS-SERVICE-001',
                    'name' => 'Ganti Oli',
                    'price' => 100000,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return compact('customerId', 'partId', 'serviceId');
            });

            $this->actingAs($cashier)
                ->post(route('owner.kasir.checkout'), [
                    'checkout_idempotency_key' => '6f8d7e55-7d88-4ee2-8b78-8ff3b9fcce01',
                    'customer_id' => $catalog['customerId'],
                    'payment_method' => 'cash',
                    'amount_paid' => 250000,
                    'parts' => [$catalog['partId']],
                    'part_quantities' => [$catalog['partId'] => 2],
                    'services' => [$catalog['serviceId']],
                ])
                ->assertRedirect(route('owner.kasir'))
                ->assertSessionHas('success');

            $tenant->run(function () use ($catalog): void {
                $this->assertDatabaseHas('sales', [
                    'customer_id' => $catalog['customerId'],
                    'status' => 'completed',
                    'subtotal' => 200000,
                    'total' => 200000,
                    'amount_paid' => 250000,
                    'change_due' => 50000,
                ]);
                $this->assertDatabaseCount('sale_items', 2);
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $catalog['partId'],
                    'stock' => 3,
                ]);
                $this->assertDatabaseHas('payments', [
                    'payment_method' => 'cash',
                    'amount' => 200000,
                    'status' => 'completed',
                ]);
                $this->assertDatabaseHas('inventory_movements', [
                    'spare_part_id' => $catalog['partId'],
                    'movement_type' => 'sale',
                    'stock_before' => 5,
                    'stock_after' => 3,
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_cashier_checkout_rejects_insufficient_stock_without_creating_a_sale(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Stok Kasir',
            'subdomain' => 'bengkel-stok-kasir',
            'package' => 'starter',
        ], 'Pemilik Stok Kasir', '081298765416');
        $cashier = User::factory()->create([
            'role' => 'Kasir',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $partId = $tenant->run(fn (): int => DB::table('spare_parts')->insertGetId([
                'sku' => 'POS-STOCK-001',
                'name' => 'Busi',
                'stock' => 1,
                'price' => 25000,
                'category' => 'Kelistrikan',
                'unit' => 'pcs',
                'minimum_stock' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $this->actingAs($cashier)
                ->post(route('owner.kasir.checkout'), [
                    'checkout_idempotency_key' => '7268820c-79c3-4fdb-bf66-45a1e448d415',
                    'payment_method' => 'cash',
                    'amount_paid' => 50000,
                    'parts' => [$partId],
                    'part_quantities' => [$partId => 2],
                ])
                ->assertSessionHasErrors('parts');

            $tenant->run(function () use ($partId): void {
                $this->assertDatabaseCount('sales', 0);
                $this->assertDatabaseHas('spare_parts', ['id' => $partId, 'stock' => 1]);
                $this->assertDatabaseCount('inventory_movements', 0);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_owner_can_add_a_mechanic_and_schedule_a_manual_service_reminder(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Pengingat',
            'subdomain' => 'bengkel-pengingat',
            'package' => 'starter',
        ], 'Pemilik Pengingat', '081298765417');

        try {
            $customerData = $tenant->run(function (): array {
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Pengingat',
                    'phone' => '081234567890',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'D 1234 REM',
                    'brand' => 'Yamaha',
                    'model' => 'NMAX',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return compact('customerId', 'vehicleId');
            });

            $this->post(route('owner.mekanik.store'), [
                'employee_code' => 'MEK-001',
                'name' => 'Mekanik Baru',
                'phone' => '081234567891',
                'position' => 'Mekanik',
                'specialization' => 'Mesin',
            ])->assertRedirect(route('owner.mekanik'));

            $this->post(route('owner.pengingat.store'), [
                'customer_id' => $customerData['customerId'],
                'vehicle_id' => $customerData['vehicleId'],
                'due_date' => now()->addWeek()->toDateString(),
                'message' => 'Jadwalkan servis berikutnya',
            ])->assertRedirect(route('owner.pengingat'))
                ->assertSessionHas('success', 'Pengingat berhasil dijadwalkan. Pesan belum dikirim otomatis.');

            $tenant->run(function () use ($customerData): void {
                $this->assertDatabaseHas('employees', [
                    'employee_code' => 'MEK-001',
                    'name' => 'Mekanik Baru',
                    'status' => 'active',
                ]);
                $this->assertDatabaseHas('service_reminders', [
                    'customer_id' => $customerData['customerId'],
                    'vehicle_id' => $customerData['vehicleId'],
                    'status' => 'upcoming',
                    'channel' => 'whatsapp',
                    'message' => 'Jadwalkan servis berikutnya',
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_starter_tenant_cannot_add_a_third_active_mechanic(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Paket Starter',
            'subdomain' => 'bengkel-paket-starter',
            'package' => 'starter',
        ], 'Pemilik Starter', '081298765418');

        try {
            $tenant->run(function (): void {
                DB::table('employees')->insert([
                    [
                        'name' => 'Mekanik Starter 1',
                        'position' => 'Mekanik',
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'name' => 'Mekanik Starter 2',
                        'position' => 'Mekanik',
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            });

            $this->from(route('owner.mekanik'))
                ->post(route('owner.mekanik.store'), [
                    'name' => 'Mekanik Starter 3',
                    'position' => 'Mekanik',
                ])
                ->assertRedirectBackWithErrors([
                    'name' => 'Paket Starter membatasi maksimal 2 karyawan/mekanik aktif.',
                ]);

            $tenant->run(function (): void {
                $this->assertDatabaseCount('employees', 2);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_pro_tenant_cannot_add_an_eleventh_active_mechanic(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Paket Pro',
            'subdomain' => 'bengkel-paket-pro',
            'package' => 'pro',
        ], 'Pemilik Pro', '081298765419');

        try {
            $tenant->run(function (): void {
                $employees = [];

                for ($index = 1; $index <= 10; $index++) {
                    $employees[] = [
                        'name' => 'Mekanik Pro '.$index,
                        'position' => 'Mekanik',
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                DB::table('employees')->insert($employees);
            });

            $this->from(route('owner.mekanik'))
                ->post(route('owner.mekanik.store'), [
                    'name' => 'Mekanik Pro 11',
                    'position' => 'Mekanik',
                ])
                ->assertRedirectBackWithErrors([
                    'name' => 'Paket Pro membatasi maksimal 10 karyawan/mekanik aktif.',
                ]);

            $tenant->run(function (): void {
                $this->assertDatabaseCount('employees', 10);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_enterprise_tenant_can_add_more_than_ten_active_mechanics(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Paket Enterprise',
            'subdomain' => 'bengkel-paket-enterprise',
            'package' => 'enterprise',
        ], 'Pemilik Enterprise', '081298765420');

        try {
            $tenant->run(function (): void {
                $employees = [];

                for ($index = 1; $index <= 10; $index++) {
                    $employees[] = [
                        'name' => 'Mekanik Enterprise '.$index,
                        'position' => 'Mekanik',
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                DB::table('employees')->insert($employees);
            });

            $this->post(route('owner.mekanik.store'), [
                'name' => 'Mekanik Enterprise 11',
                'position' => 'Mekanik',
            ])->assertRedirect(route('owner.mekanik'));

            $tenant->run(function (): void {
                $this->assertDatabaseHas('employees', [
                    'name' => 'Mekanik Enterprise 11',
                    'status' => 'active',
                ]);
                $this->assertDatabaseCount('employees', 11);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_reminder_rejects_a_vehicle_belonging_to_a_different_customer(): void
    {
        $tenant = $this->createTenantForMainAccount([
            'tenant_name' => 'Bengkel Validasi Pengingat',
            'subdomain' => 'bengkel-validasi-pengingat',
            'package' => 'starter',
        ], 'Pemilik Validasi Pengingat', '081298765418');

        try {
            $customers = $tenant->run(function (): array {
                $firstCustomerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Pertama',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $secondCustomerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Kedua',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $firstCustomerId,
                    'license_plate' => 'E 5678 ABC',
                    'brand' => 'Honda',
                    'model' => 'Beat',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return compact('secondCustomerId', 'vehicleId');
            });

            $this->post(route('owner.pengingat.store'), [
                'customer_id' => $customers['secondCustomerId'],
                'vehicle_id' => $customers['vehicleId'],
                'due_date' => now()->addDay()->toDateString(),
            ])->assertSessionHasErrors('vehicle_id');

            $tenant->run(function (): void {
                $this->assertDatabaseCount('service_reminders', 0);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    private function createTenantForMainAccount(array $tenant, string $ownerName, string $phone): Tenant
    {
        $digits = preg_replace('/\D+/', '', $phone);

        $this->post(route('register.proses'), [
            'username' => 'pemilik'.substr($digits, -6),
            'name' => $ownerName,
            'contact' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('user.menu'));

        $registrationResponse = $this->post(route('tenant.store'), array_merge([
            'owner_name' => $ownerName,
            'owner_email' => 'owner'.substr($digits, -6).'@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => $digits,
            'address' => 'Jalan Bengkel No. 1',
            'city' => 'Bandung',
        ], $tenant));
        $tenantId = basename((string) parse_url($registrationResponse->headers->get('Location'), PHP_URL_PATH));
        $registrationResponse->assertRedirect(route('tenant.payment.show', ['tenant' => $tenantId]));
        $this->post(route('tenant.payment.simulate', ['tenant' => $tenantId]), [
            'payment_method' => 'qris',
        ])->assertRedirect(route('owner.home'));

        return Tenant::query()->findOrFail(auth()->user()->tenant_id);
    }
}
