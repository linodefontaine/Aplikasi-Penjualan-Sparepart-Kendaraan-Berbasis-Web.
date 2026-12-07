<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceReminderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_work_order_schedules_tenant_reminders_and_exposes_them_to_the_consumer(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 15)->setTime(9, 0));
        $tenant = $this->createTenantForMainAccount('081211100001');

        try {
            $customerData = $tenant->run(function (): array {
                $now = now();
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Konsumen Reminder',
                    'phone' => '081234567890',
                    'central_user_id' => auth()->id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'B 1234 REM',
                    'brand' => 'Honda',
                    'model' => 'Vario',
                    'odometer' => 12000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $services = [];
                foreach (['Ganti Oli Mesin', 'Tune Up & Ganti Busi', 'Ganti Kampas Rem'] as $name) {
                    $services[$name] = DB::table('service_catalog')->insertGetId([
                        'service_code' => Str::upper(Str::random(8)),
                        'name' => $name,
                        'price' => 50000,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $workOrderId = DB::table('work_orders')->insertGetId([
                    'work_order_number' => 'WO-REMINDER-001',
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'in_progress',
                    'odometer' => 12000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($services as $name => $serviceId) {
                    DB::table('work_order_services')->insert([
                        'work_order_id' => $workOrderId,
                        'service_id' => $serviceId,
                        'service_name' => $name,
                        'quantity' => 1,
                        'unit_price' => 50000,
                        'subtotal' => 50000,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                return compact('customerId', 'vehicleId', 'workOrderId', 'services');
            });

            $this->patch(route('owner.antrean.status', ['workOrder' => $customerData['workOrderId']]), [
                'status' => 'completed',
            ])->assertRedirect(route('owner.antrean'));

            $tenant->run(function () use ($customerData): void {
                $this->assertDatabaseCount('service_reminders', 3);
                $this->assertDatabaseHas('service_reminders', [
                    'customer_id' => $customerData['customerId'],
                    'vehicle_id' => $customerData['vehicleId'],
                    'work_order_id' => $customerData['workOrderId'],
                    'service_type' => 'Ganti Oli',
                    'last_odometer' => 12000,
                    'next_odometer_target' => 14500,
                    'next_service_date' => '2026-03-15',
                    'status' => 'upcoming',
                ]);
                $this->assertDatabaseHas('service_reminders', [
                    'service_type' => 'Tune Up & Ganti Busi',
                    'next_odometer_target' => 16000,
                    'next_service_date' => '2026-05-15',
                ]);
                $this->assertDatabaseHas('service_reminders', [
                    'service_type' => 'Servis Kampas Rem',
                    'next_odometer_target' => 18000,
                    'next_service_date' => '2026-07-15',
                ]);
            });

            $ownerReminderPage = $this->get(route('owner.pengingat'));
            $ownerReminderPage->assertOk()
                ->assertSee('Jatuh Tempo Segera (H-7)')
                ->assertSee('Kirim Pengingat WhatsApp')
                ->assertSee('https://wa.me/6281234567890', false);
            foreach ([
                $tenant->getAttribute('tenant_name'),
                'B 1234 REM',
                'Ganti Oli',
                '15 Mar 2026',
            ] as $messagePart) {
                $this->assertStringContainsString(rawurlencode($messagePart), $ownerReminderPage->getContent());
            }
            $this->get(route('user.menu'))
                ->assertOk()
                ->assertSee('Pengingat Servis Saya')
                ->assertSee('Booking Servis Sekarang')
                ->assertSee('Bengkel Reminder');
            $this->get(route('user.pengingat'))
                ->assertOk()
                ->assertSee('Ganti Oli')
                ->assertSee('B 1234 REM')
                ->assertSee('Sisa 59 hari')
                ->assertSee('Estimasi 2.500 km lagi');
            $this->get(route('user.bengkel.detail', [
                'id' => $tenant->getTenantKey(),
                'service_id' => $customerData['services']['Ganti Oli Mesin'],
                'service_type' => 'Ganti Oli',
            ]))->assertOk()
                ->assertSee('value="'.$customerData['services']['Ganti Oli Mesin'].'" form="booking-form"', false)
                ->assertSee('checked', false);
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_cashier_service_checkout_schedules_a_reminder_for_the_selected_vehicle(): void
    {
        $tenant = $this->createTenantForMainAccount('081211100002');

        try {
            $data = $tenant->run(function (): array {
                $now = now();
                $customerId = DB::table('customers')->insertGetId([
                    'name' => 'Konsumen Kasir',
                    'phone' => '081234567891',
                    'central_user_id' => auth()->id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId,
                    'license_plate' => 'D 5678 KSR',
                    'brand' => 'Yamaha',
                    'model' => 'NMAX',
                    'odometer' => 20000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $serviceId = DB::table('service_catalog')->insertGetId([
                    'service_code' => 'OIL-CASHIER',
                    'name' => 'Ganti Oli',
                    'price' => 50000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return compact('customerId', 'vehicleId', 'serviceId');
            });

            $this->post(route('owner.kasir.checkout'), [
                'checkout_idempotency_key' => (string) Str::uuid(),
                'customer_id' => $data['customerId'],
                'vehicle_id' => $data['vehicleId'],
                'odometer' => 20500,
                'payment_method' => 'cash',
                'amount_paid' => 50000,
                'services' => [$data['serviceId']],
            ])->assertRedirect(route('owner.kasir'));

            $tenant->run(function (): void {
                $this->assertDatabaseHas('service_reminders', [
                    'service_type' => 'Ganti Oli',
                    'last_odometer' => 20500,
                    'next_odometer_target' => 23000,
                    'next_service_date' => now()->addMonthsNoOverflow(2)->toDateString(),
                    'status' => 'upcoming',
                ]);
                $this->assertDatabaseHas('sales', [
                    'vehicle_id' => DB::table('vehicles')->value('id'),
                    'odometer' => 20500,
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    private function createTenantForMainAccount(string $phone): Tenant
    {
        $suffix = substr(preg_replace('/\D+/', '', $phone), -6);
        $this->post(route('register.proses'), [
            'username' => 'reminderowner'.$suffix,
            'name' => 'Pemilik Reminder '.$suffix,
            'contact' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('user.menu'));

        $response = $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Reminder '.$suffix,
            'subdomain' => 'reminder-'.$suffix,
            'owner_name' => 'Pemilik Reminder '.$suffix,
            'owner_email' => 'reminderowner'.$suffix.'@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => $phone,
            'address' => 'Jalan Reminder No. 1',
            'city' => 'Yogyakarta',
            'package' => 'starter',
        ]);
        $tenantId = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $response->assertRedirect(route('tenant.payment.show', ['tenant' => $tenantId]));
        $this->post(route('tenant.payment.simulate', ['tenant' => $tenantId]), [
            'payment_method' => 'qris',
        ])->assertRedirect(route('owner.home'));

        return Tenant::query()->findOrFail(auth()->user()->tenant_id);
    }
}
