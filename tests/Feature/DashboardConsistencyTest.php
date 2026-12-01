<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_superadmin_dashboard_pages_share_consistent_shell_profile_and_logout_form(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Admin Konsisten',
            'role' => 'Super Admin',
        ]);

        $routes = [
            route('superadmin.home'),
            route('superadmin.tenant'),
            route('superadmin.laporan'),
            route('superadmin.paket'),
            route('superadmin.paket.create'),
            route('superadmin.pengaturan'),
            route('superadmin.profile.edit'),
        ];

        $this->actingAs($admin);

        foreach ($routes as $url) {
            $response = $this->get($url);

            $response->assertOk()
                ->assertSee('AMAHAY Admin')
                ->assertSee('Super Admin Konsisten')
                ->assertSee(route('superadmin.home'), false)
                ->assertSee(route('superadmin.tenant'), false)
                ->assertSee(route('superadmin.laporan'), false)
                ->assertSee(route('superadmin.paket'), false)
                ->assertSee(route('superadmin.pengaturan'), false)
                ->assertSee(route('superadmin.profile.edit'), false)
                ->assertSee('action="'.route('logout').'"', false)
                ->assertSee('id="dashboard-clock"', false)
                ->assertDontSee('Admin Platform')
                ->assertDontSee('Admin Line (Super Admin)')
                ->assertDontSee('bg-yellow-950')
                ->assertDontSee('bg-emerald-950')
                ->assertDontSee('bg-red-950');
        }
    }

    public function test_all_owner_dashboard_pages_share_consistent_sidebar_header_and_logout_form(): void
    {
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Konsisten',
            'package' => 'starter',
            'status' => 'active',
        ]);

        $owner = User::factory()->create([
            'name' => 'Owner Konsisten',
            'role' => 'Owner',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        $routes = [
            route('owner.home'),
            route('owner.antrean'),
            route('owner.kasir'),
            route('owner.stok'),
            route('owner.mekanik'),
            route('owner.pengingat'),
            route('owner.settings'),
            route('owner.subscription'),
        ];

        try {
            $this->actingAs($owner);

            foreach ($routes as $url) {
                $response = $this->get($url);

                $response->assertOk()
                    ->assertSee('Owner Konsisten')
                    ->assertSee('Kembali ke Akun Utama')
                    ->assertSee(route('user.menu'), false)
                    ->assertSee(route('owner.home'), false)
                    ->assertSee(route('owner.antrean'), false)
                    ->assertSee(route('owner.kasir'), false)
                    ->assertSee(route('owner.stok'), false)
                    ->assertSee(route('owner.mekanik'), false)
                    ->assertSee(route('owner.pengingat'), false)
                    ->assertSee(route('owner.settings'), false)
                    ->assertSee(route('owner.subscription'), false)
                    ->assertSee('action="'.route('logout').'"', false)
                    ->assertSee('id="dashboard-clock"', false);
            }

            $this->get(route('owner.mekanik'))
                ->assertOk()
                ->assertSee('Nama Pelanggan')
                ->assertSee('No. WhatsApp')
                ->assertSee('Jumlah Kendaraan')
                ->assertDontSee('Kendaraan &amp; Plat', false)
                ->assertDontSee('Kendaraan & Plat');
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_non_owner_staff_does_not_see_owner_only_sidebar_links(): void
    {
        $tenant = Tenant::create([
            'tenant_name' => 'Bengkel Staf',
            'package' => 'starter',
            'status' => 'active',
        ]);

        $cashier = User::factory()->create([
            'name' => 'Kasir Bengkel',
            'role' => 'Kasir',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $this->actingAs($cashier)
                ->get(route('owner.kasir'))
                ->assertOk()
                ->assertSee('Kasir Bengkel')
                ->assertSee(route('owner.kasir'), false)
                ->assertDontSee(route('owner.settings'), false)
                ->assertDontSee(route('owner.subscription'), false);
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }
}
