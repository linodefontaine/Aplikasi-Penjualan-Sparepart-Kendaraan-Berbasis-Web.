<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Stancl\Tenancy\Events\TenantCreated;
use Tests\TestCase;

class TenantRegistrationControllerTest extends TestCase
{
    use RefreshDatabase;

    public static function packagePrices(): array
    {
        return [
            'starter' => ['starter', 149000],
            'pro' => ['pro', 249000],
            'enterprise' => ['enterprise', 499000],
        ];
    }

    public function test_main_account_registration_does_not_create_a_tenant(): void
    {
        $this->post(route('register.proses'), [
            'username' => 'akunutama',
            'name' => 'Pengguna Utama',
            'contact' => 'utama@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('user.menu'));

        $this->assertAuthenticated();
        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseHas('users', [
            'username' => 'akunutama',
            'role' => 'Pelanggan',
            'tenant_id' => null,
        ]);
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('user.menu'), false)
            ->assertSee('← Kembali ke Menu Utama');
        $this->get(route('user.menu'))
            ->assertOk()
            ->assertSee(route('tenant.create'));
    }

    public function test_registration_forms_show_back_links_for_the_current_user_role(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('home'), false)
            ->assertSee('← Kembali ke Beranda');

        $customer = User::factory()->create(['role' => 'Pelanggan']);
        $this->actingAs($customer)
            ->get(route('tenant.create'))
            ->assertOk()
            ->assertSee(route('user.menu'), false)
            ->assertSee('← Kembali ke Menu Utama');

        $admin = User::factory()->create(['role' => 'Super Admin']);
        $this->actingAs($admin)
            ->get(route('tenant.create'))
            ->assertOk()
            ->assertSee(route('superadmin.tenant'), false)
            ->assertSee('← Kembali ke Manajemen Tenant');
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('superadmin.tenant'), false)
            ->assertSee('← Kembali ke Manajemen Tenant');
    }

    public function test_legacy_tenant_domains_are_rewritten_to_the_new_base_domain(): void
    {
        $tenant = Tenant::create(['tenant_name' => 'Bengkel Domain Lama']);
        $tenant->createDomain('bengkel-domain-lama.yuma.yume.tech');

        try {
            $migration = require database_path('migrations/2026_12_09_000001_update_legacy_tenant_domains.php');
            $migration->up();

            $this->assertDatabaseHas('domains', [
                'domain' => 'bengkel-domain-lama.yumayume.id',
                'tenant_id' => $tenant->getTenantKey(),
            ]);
            $this->assertDatabaseMissing('domains', [
                'domain' => 'bengkel-domain-lama.yuma.yume.tech',
            ]);
        } finally {
            $tenant->delete();
        }
    }

    public function test_authenticated_main_account_can_create_a_tenant_and_becomes_its_owner(): void
    {
        $customer = User::factory()->create([
            'name' => 'Pemilik Akun',
            'phone' => '08123456789',
            'email' => 'akun-utama@example.test',
            'role' => 'Pelanggan',
            'password' => 'password123',
        ]);
        $this->actingAs($customer);

        $this->get(route('tenant.create'))
            ->assertOk()
            ->assertSee('Daftarkan Tenant Bengkel')
            ->assertSee('Pemilik Akun')
            ->assertSee('Email Owner')
            ->assertSee('Password Owner')
            ->assertSee('Alamat Lengkap Bengkel')
            ->assertSee('Kota / Kabupaten')
            ->assertSee('Lanjut ke Pembayaran')
            ->assertSeeInOrder([
                'Starter Tenant — Rp 149rb / bln',
                'Pro Tenant — Rp 249rb / bln',
                'Enterprise — Rp 499rb / bln',
            ])
            ->assertSee('Paket dibayar per bulan dan aktif setelah pembayaran dikonfirmasi.')
            ->assertSee('Maksimal 2 karyawan/mekanik aktif.')
            ->assertSee('Maksimal 10 karyawan/mekanik aktif.')
            ->assertSee('Karyawan/mekanik aktif tanpa batas.');
        $registrationResponse = $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Utama',
            'subdomain' => 'bengkel-utama',
            'owner_name' => 'Pemilik Akun',
            'owner_email' => 'pemilik-utama@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => '08123456789',
            'address' => 'Jalan Utama No. 10',
            'city' => 'Bandung',
            'package' => 'starter',
        ]);
        $tenant = Tenant::query()->firstOrFail();
        $invoice = DB::table('subscription_invoices')
            ->where('tenant_id', $tenant->getTenantKey())
            ->value('invoice_number');
        $registrationResponse->assertRedirect(route('tenant.payment.show', ['tenant' => $tenant->getTenantKey()]));
        $this->assertSame('pending', $tenant->getAttribute('status'));
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
            'name' => 'Pemilik Akun',
            'email' => 'pemilik-utama@example.test',
        ]);
        $this->assertSame('Jalan Utama No. 10', $tenant->getAttribute('address'));
        $this->assertSame('Bandung', $tenant->getAttribute('city'));
        $this->get(route('tenant.payment.show', ['tenant' => $tenant->getTenantKey()]))
            ->assertOk()
            ->assertSee('Bengkel Utama')
            ->assertSee('bengkel-utama.yumayume.id')
            ->assertSee('Starter Tenant')
            ->assertSee('Rp 149.000')
            ->assertSee($invoice)
            ->assertSee('QRIS')
            ->assertSee('Virtual Account BCA')
            ->assertSee('Virtual Account BRI')
            ->assertSee('Virtual Account Mandiri');
        $this->actingAs(User::factory()->create(['role' => 'Pelanggan']))
            ->get(route('tenant.payment.show', ['tenant' => $tenant->getTenantKey()]))
            ->assertNotFound();
        $this->actingAs($customer)
            ->from(route('tenant.payment.show', ['tenant' => $tenant->getTenantKey()]))
            ->post(route('tenant.payment.simulate', ['tenant' => $tenant->getTenantKey()]), [
                'payment_method' => 'bank-transfer',
            ])
            ->assertSessionHasErrors('payment_method');
        $this->assertSame('Owner', $customer->fresh()->role);
        $this->assertSame('pending', $tenant->fresh()->getAttribute('status'));
        $this->actingAs(User::factory()->create(['role' => 'Super Admin']))
            ->get(route('superadmin.tenant'))
            ->assertOk()
            ->assertSee('MENUNGGU PEMBAYARAN');
        $this->actingAs($customer);

        $this->assertSame('starter', $tenant->getAttribute('package'));
        $this->assertDatabaseHas('domains', [
            'domain' => 'bengkel-utama.yumayume.id',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $this->get(route('tenant.create'))
            ->assertRedirect(route('tenant.checkout.show', ['invoice' => $invoice]));
        $this->post(route('tenant.payment.simulate', ['tenant' => $tenant->getTenantKey()]), [
            'payment_method' => 'va_bca',
        ])
            ->assertRedirect(route('owner.home'))
            ->assertSessionHas('success', 'Konfirmasi pembayaran berhasil dicatat. Bengkel Anda telah aktif.');
        $this->assertDatabaseHas('subscription_invoices', [
            'invoice_number' => $invoice,
            'payment_method' => 'va_bca',
            'status' => 'paid',
            'amount' => 149000,
        ]);
        $this->assertTrue($tenant->fresh()->isActive());
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
        $this->get(route('owner.subscription'))
            ->assertOk()
            ->assertSee('Starter Tenant')
            ->assertSee('Virtual Account BCA')
            ->assertSee('Lunas');
        $this->assertAuthenticatedAs($customer->fresh());
        $this->get(route('tenant.create'))->assertRedirect(route('owner.home'));
        $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Kedua',
            'subdomain' => 'bengkel-kedua',
            'package' => 'starter',
        ])->assertRedirect(route('owner.home'));
        $this->assertDatabaseCount('tenants', 1);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.proses'), [
            'email' => $customer->fresh()->email,
            'password' => 'password123',
            'role' => 'user',
        ])->assertRedirect(route('owner.home'));
        $this->assertAuthenticatedAs($customer->fresh());
        $profile = $tenant->run(fn () => DB::connection('tenant')->table('workshop_settings')->where('id', 1)->first());
        $this->assertSame('Pemilik Akun', $profile->owner_name);
        $this->assertSame('pemilik-utama@example.test', $profile->owner_email);
        $this->assertSame('Jalan Utama No. 10', $profile->address);
    }

    public function test_guest_cannot_open_or_submit_tenant_creation(): void
    {
        $this->get(route('tenant.create'))->assertRedirect(route('login'));
        $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Tamu',
            'subdomain' => 'bengkel-tamu',
            'package' => 'starter',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_tenant_domain_uses_the_current_host_when_no_base_domain_is_configured(): void
    {
        config(['tenancy.base_domain' => null]);
        $customer = User::factory()->create([
            'role' => 'Pelanggan',
            'phone' => '08123456789',
            'password' => 'password123',
        ]);

        $response = $this->actingAs($customer)->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Host',
            'subdomain' => 'bengkel-host',
            'owner_name' => 'Pemilik Host',
            'owner_email' => 'pemilik-host@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => '08123456789',
            'address' => 'Jalan Host No. 1',
            'city' => 'Jakarta',
            'package' => 'starter',
        ]);
        $tenantId = $customer->fresh()->tenant_id;
        $response->assertRedirect(route('tenant.payment.show', ['tenant' => $tenantId]));
        $this->assertDatabaseHas('domains', [
            'domain' => 'bengkel-host.yumayume.id',
            'tenant_id' => $tenantId,
        ]);
    }

    #[DataProvider('packagePrices')]
    public function test_registration_creates_an_invoice_for_the_selected_package(string $package, int $amount): void
    {
        $customer = User::factory()->create([
            'role' => 'Pelanggan',
            'phone' => '08123456789',
            'password' => 'password123',
        ]);

        $response = $this->actingAs($customer)->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Paket '.ucfirst($package),
            'subdomain' => 'bengkel-'.$package,
            'owner_name' => 'Pemilik Paket',
            'owner_email' => 'owner-'.$package.'@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => '08123456789',
            'address' => 'Jalan Paket No. 1',
            'city' => 'Bandung',
            'package' => $package,
        ]);
        $tenantId = $customer->fresh()->tenant_id;
        $invoice = DB::table('subscription_invoices')
            ->where('tenant_id', $tenantId)
            ->value('invoice_number');

        $response->assertRedirect(route('tenant.payment.show', ['tenant' => $tenantId]));
        $this->assertDatabaseHas('subscription_invoices', [
            'invoice_number' => $invoice,
            'package' => $package,
            'amount' => $amount,
            'status' => 'pending',
        ]);
    }

    public function test_existing_tenant_owner_is_redirected_to_the_dashboard_instead_of_creating_another_tenant(): void
    {
        Event::fake([TenantCreated::class]);
        $tenant = Tenant::create([
            'tenant_name' => 'Toko Sudah Ada',
            'package' => 'starter',
        ]);
        $owner = User::factory()->create([
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        $this->actingAs($owner);
        $this->get(route('tenant.create'))->assertRedirect(route('owner.home'));
        $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Kedua',
            'subdomain' => 'bengkel-kedua',
            'package' => 'starter',
        ])
            ->assertRedirect(route('owner.home'));

        $this->assertDatabaseCount('tenants', 1);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);
    }

    public function test_duplicate_subdomain_does_not_promote_the_main_account(): void
    {
        Event::fake([TenantCreated::class]);
        $existingTenant = Tenant::create([
            'tenant_name' => 'Tenant Awal',
            'package' => 'starter',
        ]);
        $existingTenant->createDomain('bengkel-terpakai.yumayume.id');
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        $this->actingAs($customer)
            ->post(route('tenant.store'), [
                'tenant_name' => 'Tenant Baru',
                'subdomain' => 'bengkel-terpakai',
                'package' => 'starter',
            ])
            ->assertSessionHasErrors('subdomain');

        $this->assertDatabaseCount('tenants', 1);
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'Pelanggan',
            'tenant_id' => null,
        ]);
    }
}
