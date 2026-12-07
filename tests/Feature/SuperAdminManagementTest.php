<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class SuperAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_admin_profile_and_does_not_show_unmeasured_sample_metrics(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminutama',
            'name' => 'Admin Utama',
            'role' => 'Super Admin',
        ]);

        $this->actingAs($admin)
            ->get(route('superadmin.home'))
            ->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee(route('superadmin.profile.edit'))
            ->assertSee('Rp 0')
            ->assertSee('0 nota selesai')
            ->assertDontSee('Rp 5.378.000')
            ->assertDontSee('142 Nota')
            ->assertDontSee('99.9%')
            ->assertSee('Pemantauan uptime belum dikonfigurasi.');
    }

    public function test_superadmin_settings_show_the_central_brand_and_domain(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->get(route('superadmin.pengaturan'))
            ->assertOk()
            ->assertSee('Nama Aplikasi')
            ->assertSee('AMAHAY')
            ->assertSee('URL Utama')
            ->assertSee('https://yumayume.id');

        $this->assertContains('yumayume.id', config('tenancy.central_domains'));
        $this->assertContains('127.0.0.1', config('tenancy.central_domains'));
        $this->assertContains('localhost', config('tenancy.central_domains'));
    }

    public function test_superadmin_can_manage_plans_and_changes_sync_to_registration_and_estimates(): void
    {
        Event::fake([TenantCreated::class]);
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->get(route('superadmin.paket'))
            ->assertOk()
            ->assertSee('Edit Paket Starter')
            ->assertSee('Edit Paket Pro')
            ->assertSee('Edit Paket Enterprise')
            ->assertSee(route('superadmin.paket.create'), false);

        $this->get(route('superadmin.paket.create'))
            ->assertOk()
            ->assertSee('Daftarkan Paket Baru');
        $this->post(route('superadmin.paket.store'), [
            'name' => 'Paket Khusus',
            'slug' => 'khusus',
            'monthly_price' => 325000,
            'cashier_limit' => 3,
            'mechanic_limit' => 7,
            'benefits' => "POS lengkap\nLaporan lanjutan",
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.paket'));

        $this->assertDatabaseHas('subscription_plans', [
            'slug' => 'khusus',
            'monthly_price' => 325000,
            'cashier_limit' => 3,
            'mechanic_limit' => 7,
            'is_active' => 1,
        ]);
        $tenant = Tenant::create([
            'tenant_name' => 'Tenant Paket Khusus',
            'package' => 'khusus',
            'status' => 'active',
        ]);

        $this->patch(route('superadmin.paket.update', ['slug' => 'khusus']), [
            'name' => 'Paket Khusus Plus',
            'slug' => 'khusus',
            'monthly_price' => 375000,
            'cashier_limit' => 4,
            'mechanic_limit' => 8,
            'benefits' => "POS lengkap\nLaporan lanjutan\nDukungan prioritas",
            'is_active' => 1,
            'is_recommended' => 1,
        ])->assertRedirect(route('superadmin.paket'));

        $this->get(route('tenant.create'))
            ->assertOk()
            ->assertSee('Paket Khusus Plus — Rp 375rb / bln');
        $this->get(route('superadmin.paket'))
            ->assertOk()
            ->assertSee('Paket Khusus Plus')
            ->assertSee('Rp 375.000')
            ->assertSee('Kasir: 4 · Mekanik: 8');
        $this->assertDatabaseHas('subscription_plans', [
            'slug' => 'khusus',
            'name' => 'Paket Khusus Plus',
            'monthly_price' => 375000,
            'is_recommended' => 1,
        ]);
        $this->assertModelExists($tenant);

        $this->post(route('superadmin.paket.store'), [
            'name' => 'Paket Sementara',
            'slug' => 'sementara',
            'monthly_price' => 100000,
            'benefits' => 'Uji hapus',
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.paket'));
        $this->delete(route('superadmin.paket.destroy', ['slug' => 'sementara']))
            ->assertRedirect(route('superadmin.paket'));
        $this->assertDatabaseMissing('subscription_plans', ['slug' => 'sementara']);
    }

    public function test_superadmin_can_create_a_tenant_from_tenant_management(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->get(route('superadmin.tenant'))
            ->assertOk()
            ->assertSee(route('tenant.create'), false)
            ->assertSee('+ Daftarkan Bengkel Baru');

        $this->get(route('tenant.create'))
            ->assertOk()
            ->assertSee(route('superadmin.tenant'), false)
            ->assertSee('← Kembali ke Manajemen Tenant')
            ->assertSee('Tambahkan tenant bengkel baru secara langsung oleh Super Admin.')
            ->assertSee('Simpan & Aktifkan Tenant')
            ->assertDontSee('Akun utama</p>');

        $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Superadmin',
            'subdomain' => 'bengkel-superadmin',
            'owner_name' => 'Owner Superadmin',
            'owner_email' => 'owner-superadmin@example.test',
            'owner_password' => 'ownerpass123',
            'owner_password_confirmation' => 'ownerpass123',
            'phone' => '08123456789',
            'address' => 'Jalan Superadmin No. 1',
            'city' => 'Jakarta',
            'package' => 'pro',
        ])
            ->assertRedirect(route('superadmin.tenant'))
            ->assertSessionHas('success', 'Tenant Bengkel Superadmin berhasil dibuat.');

        $tenant = Tenant::query()->where('data->tenant_name', 'Bengkel Superadmin')->firstOrFail();
        $this->assertSame('active', $tenant->getAttribute('status'));
        $this->assertSame('pro', $tenant->getAttribute('package'));
        $this->assertSame('Jalan Superadmin No. 1', $tenant->getAttribute('address'));
        $this->assertSame('Jakarta', $tenant->getAttribute('city'));
        $this->assertDatabaseHas('domains', [
            'tenant_id' => $tenant->getTenantKey(),
            'domain' => 'bengkel-superadmin.yumayume.id',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'owner-superadmin@example.test',
            'name' => 'Owner Superadmin',
            'phone' => '08123456789',
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'Super Admin',
            'tenant_id' => null,
        ]);
        $this->assertDatabaseCount('subscription_invoices', 0);

        $this->get(route('superadmin.tenant'))
            ->assertOk()
            ->assertSee('Tenant Bengkel Superadmin berhasil dibuat.')
            ->assertSee('Bengkel Superadmin')
            ->assertSee('owner-superadmin@example.test')
            ->assertSee('Jalan Superadmin No. 1');
        $profile = $tenant->run(fn () => DB::connection('tenant')->table('workshop_settings')->where('id', 1)->first());
        $this->assertSame('Bengkel Superadmin', $profile->workshop_name);
        $this->assertSame('Owner Superadmin', $profile->owner_name);
        $this->assertSame('pro', $profile->package);
    }

    public function test_superadmin_can_edit_tenant_biodata_and_syncs_tenant_settings(): void
    {
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Lama',
            'owner_name' => 'Owner Lama',
            'owner_email' => 'owner-lama@example.test',
            'phone' => '08123456789',
            'address' => 'Jalan Lama No. 1',
            'city' => 'Bandung',
            'package' => 'starter',
            'status' => 'active',
        ]);
        $tenant->createDomain('bengkel-lama.yumayume.id');
        $owner = User::factory()->create([
            'name' => 'Owner Lama',
            'email' => 'owner-lama@example.test',
            'phone' => '08123456789',
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->get(route('superadmin.tenant.edit', $tenant))
            ->assertOk()
            ->assertSee('Edit Biodata Bengkel')
            ->assertSee('Email Owner')
            ->assertSee('Kota / Kabupaten');

        $this->patch(route('superadmin.tenant.update', $tenant), [
            'tenant_name' => 'Bengkel Baru',
            'subdomain' => 'bengkel-baru',
            'owner_name' => 'Owner Baru',
            'owner_email' => 'owner-baru@example.test',
            'owner_password' => 'newpassword123',
            'owner_password_confirmation' => 'newpassword123',
            'phone' => '08129876543',
            'address' => 'Jalan Baru No. 2',
            'city' => 'Surabaya',
            'package' => 'pro',
        ])->assertRedirect(route('superadmin.tenant'));

        $tenant->refresh();
        $owner->refresh();
        $this->assertSame('Bengkel Baru', $tenant->getAttribute('tenant_name'));
        $this->assertSame('pro', $tenant->getAttribute('package'));
        $this->assertSame('Owner Baru', $owner->name);
        $this->assertSame('owner-baru@example.test', $owner->email);
        $this->assertSame('08129876543', $owner->phone);
        $this->assertDatabaseHas('domains', [
            'domain' => 'bengkel-baru.yumayume.id',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $profile = $tenant->run(fn () => DB::connection('tenant')->table('workshop_settings')->where('id', 1)->first());
        $this->assertSame('Bengkel Baru', $profile->workshop_name);
        $this->assertSame('Owner Baru', $profile->owner_name);
        $this->assertSame('Surabaya', $profile->city);
    }

    public function test_superadmin_can_edit_own_profile_and_password(): void
    {
        $admin = User::factory()->create([
            'username' => 'adminlama',
            'name' => 'Admin Lama',
            'email' => 'adminlama@example.com',
            'password' => 'password123',
            'role' => 'Super Admin',
        ]);

        $this->actingAs($admin)
            ->get(route('superadmin.profile.edit'))
            ->assertOk()
            ->assertSee('Admin Lama');

        $this->patch(route('superadmin.profile.update'), [
            'username' => 'adminbaru',
            'name' => 'Admin Baru',
            'email' => 'adminbaru@example.com',
            'phone' => '08123456789',
            'current_password' => 'password123',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertRedirect(route('superadmin.profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'username' => 'adminbaru',
            'name' => 'Admin Baru',
            'email' => 'adminbaru@example.com',
            'phone' => '08123456789',
            'role' => 'Super Admin',
        ]);
        $this->assertTrue(Hash::check('new-password123', $admin->fresh()->password));
    }

    public function test_non_admin_cannot_edit_superadmin_profile(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Pelanggan']))
            ->get(route('superadmin.profile.edit'))
            ->assertForbidden();
    }

    public function test_superadmin_can_change_tenant_status_and_inactive_tenants_are_hidden_and_blocked(): void
    {
        Event::fake([TenantCreated::class]);
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Moderasi',
            'package' => 'starter',
        ]);
        $owner = User::factory()->create([
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
            'password' => 'password123',
        ]);
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->patch(route('superadmin.tenant.status', $tenant), [
                'status' => 'banned',
                'status_reason' => 'Pelanggaran aturan',
            ])
            ->assertRedirect(route('superadmin.tenant'))
            ->assertSessionHas('success');

        $this->assertSame('banned', $tenant->fresh()->getAttribute('status'));
        $this->assertSame('Pelanggaran aturan', $tenant->fresh()->getAttribute('status_reason'));
        $this->actingAs(User::factory()->create(['role' => 'Pelanggan']))
            ->get(route('user.menu'))
            ->assertDontSee('Bengkel Moderasi');
        $this->actingAs($owner)
            ->get(route('user.menu'))
            ->assertOk()
            ->assertSee('Tenant tidak aktif')
            ->assertDontSee(route('owner.home'));
        $this->actingAs($owner)
            ->get(route('owner.home'))
            ->assertForbidden();
        $this->post(route('tenant.login.proses'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->patch(route('superadmin.tenant.status', $tenant), [
                'status' => 'active',
            ])
            ->assertRedirect(route('superadmin.tenant'));

        $this->assertSame('active', $tenant->fresh()->getAttribute('status'));
        $this->actingAs($owner)
            ->get(route('user.menu'))
            ->assertOk()
            ->assertSee(route('owner.home'));
    }

    public function test_permanent_tenant_deletion_requires_name_confirmation_and_unlinks_users(): void
    {
        Event::fake([TenantCreated::class, TenantDeleted::class]);
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Hapus',
            'package' => 'starter',
        ]);
        $tenant->createDomain('bengkel-hapus.yumayume.id');
        DB::table('subscription_invoices')->insert([
            'tenant_id' => $tenant->getTenantKey(),
            'invoice_number' => 'INV-BENGKEL-HAPUS',
            'package' => 'starter',
            'package_name' => 'Starter',
            'amount' => 99000,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $owner = User::factory()->create([
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->delete(route('superadmin.tenant.destroy', $tenant), [
                'confirmation' => 'Nama Salah',
            ])
            ->assertSessionHasErrors('confirmation');

        $this->assertModelExists($tenant->fresh());

        $this->delete(route('superadmin.tenant.destroy', $tenant), [
            'confirmation' => 'Bengkel Hapus',
        ])->assertRedirect(route('superadmin.tenant'));

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->getTenantKey()]);
        $this->assertDatabaseMissing('domains', ['tenant_id' => $tenant->getTenantKey()]);
        $this->assertDatabaseMissing('subscription_invoices', ['tenant_id' => $tenant->getTenantKey()]);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'role' => 'Pelanggan',
            'tenant_id' => null,
        ]);
        Event::assertDispatched(TenantDeleted::class);
    }

    public function test_superadmin_can_delete_tenant_without_a_database_or_active_transaction(): void
    {
        Event::fake([TenantCreated::class]);
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Tanpa Database',
            'package' => 'starter',
        ]);
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $transactionLevelAtDeletion = null;
        $transactionLevelBeforeRequest = DB::transactionLevel();

        $this->assertFileDoesNotExist(database_path($tenant->database()->getName()));

        Event::listen(TenantDeleted::class, function () use (&$transactionLevelAtDeletion): void {
            $transactionLevelAtDeletion = DB::transactionLevel();

            throw new QueryException(
                'tenant',
                'DROP DATABASE `tenant`',
                [],
                new \PDOException('Database does not exist', 1008),
            );
        });

        $this->actingAs($admin)
            ->delete(route('superadmin.tenant.destroy', $tenant), [
                'confirmation' => 'Bengkel Tanpa Database',
            ])
            ->assertRedirect(route('superadmin.tenant'));

        $this->assertSame($transactionLevelBeforeRequest, $transactionLevelAtDeletion);
        $this->assertDatabaseMissing('tenants', ['id' => $tenant->getTenantKey()]);
    }

    public function test_package_distribution_uses_current_tenant_records_and_statuses(): void
    {
        Event::fake([TenantCreated::class]);
        $activeTenant = Tenant::create([
            'tenant_name' => 'Starter Aktif',
            'package' => 'starter',
            'status' => 'active',
        ]);
        User::factory()->create([
            'role' => 'Owner',
            'tenant_id' => $activeTenant->getTenantKey(),
        ]);
        Tenant::create([
            'tenant_name' => 'Starter Nonaktif',
            'package' => 'starter',
            'status' => 'inactive',
        ]);
        Tenant::create([
            'tenant_name' => 'Pro Diblokir',
            'package' => 'pro',
            'status' => 'banned',
        ]);
        $this->assertSame('active', $activeTenant->fresh()->getAttribute('status'));
        $this->assertTrue($activeTenant->fresh()->isActive());

        $this->actingAs(User::factory()->create(['role' => 'Super Admin']))
            ->get(route('superadmin.paket'))
            ->assertOk()
            ->assertSee('Distribusi Tenant dan Akun Tenant')
            ->assertSee('Rp 149.000')
            ->assertSee('1')
            ->assertDontSee('8 Bengkel')
            ->assertDontSee('12 Bengkel')
            ->assertDontSee('2 Bengkel')
            ->assertViewHas('packageDistribution', function (array $distribution): bool {
                return $distribution['starter']['active_tenant_count'] === 1
                    && $distribution['starter']['active_user_count'] === 1
                    && $distribution['starter']['inactive_tenant_count'] === 1
                    && $distribution['pro']['active_tenant_count'] === 0
                    && $distribution['pro']['inactive_tenant_count'] === 1;
            });
    }

    public function test_dashboard_and_financial_report_aggregate_real_monthly_tenant_data(): void
    {
        $this->travelTo(new \DateTimeImmutable('2026-11-09T08:30:00+07:00'));
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Laporan Aktual',
            'package' => 'starter',
        ]);

        try {
            $tenant->run(function (): void {
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Pelanggan Laporan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'B 1234 TEST',
                    'brand' => 'Honda',
                    'model' => 'Beat',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('work_orders')->insert([
                    'work_order_number' => 'WO-LAPORAN-001',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'completed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('sales')->insert([
                    'invoice_number' => 'INV-LAPORAN-001',
                    'status' => 'completed',
                    'total' => 275000,
                    'sold_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            $admin = User::factory()->create(['role' => 'Super Admin']);
            $this->actingAs($admin)
                ->get(route('superadmin.home'))
                ->assertOk()
                ->assertSee('Rp 275.000')
                ->assertSee('1 nota selesai')
                ->assertSee('1 Servis');

            $this->get(route('superadmin.laporan'))
                ->assertOk()
                ->assertSee('Bengkel Laporan Aktual')
                ->assertSee('Rp 275.000')
                ->assertSee('WO-LAPORAN-001')
                ->assertDontSee('BENGKEL MAJU JAYA')
                ->assertDontSee('Agus Supriyadi');
        } finally {
            $tenant->delete();
        }
    }
}
