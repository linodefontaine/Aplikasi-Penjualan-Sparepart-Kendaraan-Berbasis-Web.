<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_directory_is_guest_accessible_but_storefront_requires_customer_login(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765438');
        $otherTenant = $this->createTenantForMainAccount('081298765439');
        $customer = User::factory()->create([
            'role' => 'Pelanggan',
            'password' => 'password123',
        ]);
        $this->configureMarketplace($tenant);
        $tenant->setAttribute('banner_path', 'bengkels/banner.jpg');
        $tenant->save();
        $this->createPart($tenant, 3);
        $this->createPart($otherTenant, 5, 'Sparepart Tenant Lain');
        $tenant->run(function (): void {
            DB::table('service_catalog')->insert([
                [
                    'service_code' => 'SRV-OIL',
                    'name' => 'Ganti Oli',
                    'description' => 'Perawatan oli mesin',
                    'price' => 50000,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'service_code' => 'SRV-MAJOR',
                    'name' => 'Servis Besar',
                    'description' => 'Overhaul mesin',
                    'price' => 250000,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        });

        try {
            $this->actingAs($customer)->get(route('user.menu'))
                ->assertOk()
                ->assertSee(route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]))
                ->assertSeeText('Booking & Detail Bengkel')
                ->assertSee('Beli Sparepart')
                ->assertDontSee('Hubungi via WhatsApp');

            $this->get(route('user.menu', [
                'search' => 'Marketplace',
                'filter' => 'ganti-oli',
            ]))
                ->assertOk()
                ->assertSee('name="filter" value="ganti-oli"', false)
                ->assertSee(route('user.menu', ['search' => 'Marketplace', 'filter' => 'servis-besar']))
                ->assertSee(route('user.menu', ['search' => 'Marketplace']))
                ->assertSee('Bengkel Marketplace 765438')
                ->assertDontSee('Bengkel Marketplace 765439');

            $this->get(route('user.menu', ['filter' => 'servis-besar']))
                ->assertOk()
                ->assertSee('Bengkel Marketplace 765438')
                ->assertDontSee('Bengkel Marketplace 765439');

            $this->get(route('user.menu', ['filter' => 'booking']))
                ->assertOk()
                ->assertSee('Bengkel Marketplace 765438')
                ->assertSee('Bengkel Marketplace 765439');

            $this->get(route('user.menu', ['filter' => 'terdekat']))
                ->assertOk()
                ->assertSee('Bengkel Marketplace 765438')
                ->assertSee('Bengkel Marketplace 765439');

            $this->get(route('user.menu', ['filter' => 'stok-sparepart']))
                ->assertOk()
                ->assertSee('Bengkel Marketplace 765438')
                ->assertSee('Bengkel Marketplace 765439');

            auth()->logout();

            $this->get(route('home'))
                ->assertOk()
                ->assertSee(route('public.bengkel'));

            $this->get(route('public.bengkel'))
                ->assertOk()
                ->assertSee('Bengkel Marketplace')
                ->assertSee('Jl. Bengkel Marketplace No. 1')
                ->assertSee('bengkels/banner.jpg')
                ->assertSee('Beli Sparepart')
                ->assertDontSee('Hubungi via WhatsApp');

            $this->get(route('user.menu'))->assertRedirect(route('login'));
            $this->get(route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]))
                ->assertRedirect(route('login'));
            $detailUrl = route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]);
            $this->get($detailUrl)
                ->assertRedirect(route('login'))
                ->assertSessionHas('url.intended', $detailUrl);

            $this->post(route('login.proses'), [
                'email' => $customer->email,
                'password' => 'password123',
                'role' => 'user',
            ])->assertRedirect($detailUrl);
            $this->assertAuthenticatedAs($customer);

            $this->get($detailUrl)
                ->assertOk()
                ->assertSee('Bengkel Marketplace')
                ->assertSee('Booking Servis')
                ->assertSee('Kampas Rem Marketplace')
                ->assertSee('Tersedia 3')
                ->assertSee('Hubungi via WhatsApp')
                ->assertDontSee('Sparepart Tenant Lain');

            $this->get(route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]))
                ->assertOk()
                ->assertSee('Kampas Rem Marketplace')
                ->assertSee('Tersedia 3')
                ->assertDontSee('Sparepart Tenant Lain')
                ->assertSee('+ Keranjang');
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
            $otherTenant->delete();
        }
    }

    public function test_customer_cart_is_isolated_per_tenant_and_cleared_only_after_successful_payment(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765440');
        $otherTenant = $this->createTenantForMainAccount('081298765441');
        $this->configureMarketplace($tenant);
        $this->configureMarketplace($otherTenant);
        $partId = $this->createPart($tenant, 3, 'Kampas Bengkel Pertama');
        $otherPartId = $this->createPart($otherTenant, 4, 'Oli Bengkel Kedua');
        $customer = User::factory()->create(['role' => 'Pelanggan']);
        $cartKey = 'cart.tenant.'.$tenant->getTenantKey();
        $otherCartKey = 'cart.tenant.'.$otherTenant->getTenantKey();

        try {
            $this->actingAs($customer)
                ->post(route('user.bengkel.keranjang.add', ['id' => $tenant->getTenantKey()]), [
                    'part_id' => $partId,
                    'quantity' => 1,
                    'buy_now' => 0,
                ])
                ->assertRedirect(route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()]));
            $this->from(route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()]))
                ->post(route('user.bengkel.keranjang.add', ['id' => $tenant->getTenantKey()]), [
                    'part_id' => $partId,
                    'quantity' => 3,
                    'buy_now' => 0,
                ])
                ->assertSessionHasErrors('quantity');
            $this->post(route('user.bengkel.keranjang.add', ['id' => $otherTenant->getTenantKey()]), [
                'part_id' => $otherPartId,
                'quantity' => 2,
                'buy_now' => 0,
            ])->assertRedirect(route('user.bengkel.keranjang', ['id' => $otherTenant->getTenantKey()]));

            $this->assertSame([$partId => 1], session($cartKey));
            $this->assertSame([$otherPartId => 2], session($otherCartKey));
            $this->get(route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()]))
                ->assertOk()
                ->assertSee('Kampas Bengkel Pertama')
                ->assertDontSee('Oli Bengkel Kedua');
            $this->get(route('user.bengkel.keranjang', ['id' => $otherTenant->getTenantKey()]))
                ->assertOk()
                ->assertSee('Oli Bengkel Kedua')
                ->assertDontSee('Kampas Bengkel Pertama');

            $this->post(route('user.bengkel.keranjang.selection', ['id' => $tenant->getTenantKey()]), [
                'selected' => [$partId],
            ])->assertSessionHasNoErrors();

            $response = $this->post(route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]), [
                'cart_checkout' => 1,
                'items' => [
                    ['part_id' => $partId, 'quantity' => 1],
                ],
                'payment_method' => 'cash',
                'fulfillment_method' => 'pickup',
                'customer_note' => 'Mohon disiapkan.',
            ]);
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
            $response->assertRedirect(route('user.bengkel.pembayaran', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]));

            $this->post(route('user.bengkel.pembayaran.simulasi', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'cash'])
                ->assertRedirect(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]));

            $tenant->run(function () use ($invoice): void {
                $sale = DB::table('sales')->where('invoice_number', $invoice)->first();
                $payment = DB::table('payments')->where('sale_id', $sale->id)->first();

                $this->assertSame('pending', $sale->status);
                $this->assertSame('cash', $payment->payment_method);
                $this->assertSame('pending', $payment->status);
                $this->assertNull($payment->paid_at);
            });

            $this->assertNull(session($cartKey));
            $this->assertSame([$otherPartId => 2], session($otherCartKey));
            $this->get(route('user.riwayat'))
                ->assertOk()
                ->assertSee($invoice);

            $tenant->run(function () use ($partId, $invoice): void {
                $this->assertDatabaseHas('spare_parts', ['id' => $partId, 'stock' => 3]);
                $this->assertDatabaseHas('sales', [
                    'invoice_number' => $invoice,
                    'status' => 'pending',
                    'notes' => 'Mohon disiapkan.',
                ]);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => DB::table('sales')->where('invoice_number', $invoice)->value('id'),
                    'status' => 'pending',
                ]);
                $this->assertDatabaseCount('inventory_movements', 0);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
            $otherTenant->delete();
        }
    }

    public function test_customer_can_order_from_a_tenant_catalog_without_immediate_stock_deduction(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765431');
        $owner = auth()->user();
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 3);
        $customer = User::factory()->create([
            'role' => 'Pelanggan',
            'phone' => '081234567801',
        ]);

        try {
            $this->actingAs($customer)
                ->get(route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]))
                ->assertOk()
                ->assertSee('Kampas Rem Marketplace')
                ->assertSee('Tersedia 3');

            $response = $this->post(route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]), [
                'items' => [
                    ['part_id' => $partId, 'quantity' => 2],
                ],
                'payment_method' => 'bank_transfer',
                'fulfillment_method' => 'shipping',
                'delivery_address' => 'Jl. Merdeka No. 10',
            ]);
            $response->assertRedirect();
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));

            $tenant->run(function () use ($customer, $partId, $invoice): void {
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $partId,
                    'stock' => 3,
                ]);
                $this->assertDatabaseHas('sales', [
                    'invoice_number' => $invoice,
                    'status' => 'pending',
                    'total' => 155000,
                    'fulfillment_method' => 'shipping',
                    'delivery_address' => 'Jl. Merdeka No. 10',
                ]);
                $this->assertDatabaseHas('payments', [
                    'payment_method' => 'bank_transfer',
                    'amount' => 155000,
                    'status' => 'pending',
                ]);
                $this->assertDatabaseHas('customers', [
                    'central_user_id' => $customer->id,
                    'name' => $customer->name,
                ]);
            });

            $this->actingAs($owner)
                ->get(route('owner.kasir'))
                ->assertOk()
                ->assertSee($invoice)
                ->assertSee('Kampas Rem Marketplace')
                ->assertSee('Konfirmasi pembayaran');

            $this->actingAs($customer)->get(route('user.bengkel.pembayaran', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]))
                ->assertOk()
                ->assertSee($invoice)
                ->assertSee('Pilih metode pembayaran')
                ->assertSee('Virtual Account BCA')
                ->assertSee('Virtual Account BRI')
                ->assertSee('Virtual Account BNI')
                ->assertSee('Virtual Account Mandiri')
                ->assertSee('Bayar di Tempat / Ambil di Toko');

            $otherCustomer = User::factory()->create(['role' => 'Pelanggan']);
            $this->actingAs($otherCustomer)
                ->get(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]))
                ->assertNotFound();

            $this->actingAs($customer)
                ->post(route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]), [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 2],
                    ],
                    'payment_method' => 'bank_transfer',
                    'fulfillment_method' => 'pickup',
                ])
                ->assertSessionHasErrors('items');

            $this->actingAs($owner)
                ->post(route('owner.kasir.checkout'), [
                    'checkout_idempotency_key' => (string) Str::uuid(),
                    'parts' => [$partId],
                    'part_quantities' => [$partId => 2],
                    'payment_method' => 'cash',
                    'amount_paid' => 150000,
                ])
                ->assertSessionHasErrors('parts');
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_owner_confirmation_deducts_stock_and_completes_the_payment(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765432');
        $owner = auth()->user();
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 4);
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        try {
            $response = $this->actingAs($customer)->post(
                route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]),
                [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 2],
                    ],
                    'payment_method' => 'qris',
                    'fulfillment_method' => 'pickup',
                ],
            );
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
            $saleId = $tenant->run(fn (): int => (int) DB::table('sales')
                ->where('invoice_number', $invoice)
                ->value('id'));

            $this->actingAs($owner)
                ->post(route('owner.kasir.pesanan.confirm', ['sale' => $saleId]))
                ->assertRedirect(route('owner.kasir'))
                ->assertSessionHas('success', 'Pembayaran dikonfirmasi dan stok telah diperbarui.');

            $tenant->run(function () use ($partId, $saleId): void {
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $partId,
                    'stock' => 2,
                ]);
                $this->assertDatabaseHas('sales', [
                    'id' => $saleId,
                    'status' => 'completed',
                    'amount_paid' => 150000,
                ]);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $saleId,
                    'status' => 'completed',
                ]);
                $this->assertDatabaseHas('inventory_movements', [
                    'spare_part_id' => $partId,
                    'movement_type' => 'sale',
                    'quantity' => 2,
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                ]);
            });

            $this->post(route('owner.kasir.pesanan.confirm', ['sale' => $saleId]))
                ->assertNotFound();
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_customer_can_simulate_payment_and_cannot_access_an_invoice_through_another_tenant(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765435');
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 3);
        $otherTenant = $this->createTenantForMainAccount('081298765436');
        $otherPartId = $this->createPart($otherTenant, 4);
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        try {
            $response = $this->actingAs($customer)->post(
                route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]),
                [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 2],
                    ],
                    'payment_method' => 'qris',
                    'fulfillment_method' => 'pickup',
                ],
            );
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));

            $this->actingAs($customer)
                ->get(route('user.riwayat'))
                ->assertOk()
                ->assertSee($invoice)
                ->assertSee('Bayar Sekarang');

            $this->post(route('user.bengkel.pembayaran.metode', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'va_bca'])
                ->assertRedirect(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]));

            $this->post(route('user.bengkel.pembayaran.simulasi', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'va_bca'])
                ->assertRedirect(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]));

            $this->get(route('user.bengkel.pembayaran', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]))
                ->assertOk()
                ->assertSee('Struk Lunas')
                ->assertSee('Cetak struk');

            $this->actingAs($customer)
                ->get(route('user.riwayat'))
                ->assertOk()
                ->assertSee($invoice)
                ->assertSee('Lihat Struk');

            $tenant->run(function () use ($invoice, $partId): void {
                $sale = DB::table('sales')->where('invoice_number', $invoice)->first();
                $this->assertSame('completed', $sale->status);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $sale->id,
                    'payment_method' => 'va_bca',
                    'status' => 'completed',
                ]);
                $this->assertDatabaseHas('spare_parts', ['id' => $partId, 'stock' => 1]);
                $this->assertDatabaseCount('inventory_movements', 1);
            });

            $this->actingAs($customer)
                ->get(route('user.bengkel.pembayaran', [
                    'id' => $otherTenant->getTenantKey(),
                    'invoice' => $invoice,
                ]))
                ->assertNotFound();

            $this->post(route('user.bengkel.pembayaran.simulasi', [
                'id' => $otherTenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'va_bca'])
                ->assertNotFound();

            $otherTenant->run(function () use ($otherPartId): void {
                $this->assertDatabaseCount('sales', 0);
                $this->assertDatabaseHas('spare_parts', ['id' => $otherPartId, 'stock' => 4]);
                $this->assertDatabaseCount('inventory_movements', 0);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
            $otherTenant->delete();
        }
    }

    public function test_customer_qris_checkout_renders_payment_instructions_and_completes_the_sale(): void
    {
        config([
            'services.qris.sandbox_enabled' => true,
            'services.qris.fake_unavailable' => false,
        ]);
        $tenant = $this->createTenantForMainAccount('081298765437');
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 2);
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        try {
            $response = $this->actingAs($customer)->post(
                route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]),
                [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 1],
                    ],
                    'payment_method' => 'qris',
                    'fulfillment_method' => 'pickup',
                ],
            );
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));

            $this->post(route('user.bengkel.pembayaran.metode', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'qris'])
                ->assertRedirect(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]));

            $this->get(route('user.bengkel.pembayaran', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]))
                ->assertOk()
                ->assertSee('<svg', false)
                ->assertSee('flex flex-col items-center gap-4 text-center', false)
                ->assertSee('w-44 h-44 mx-auto rounded-xl border border-zinc-200 p-2 bg-white', false)
                ->assertSee('Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking Anda, lalu klik Konfirmasi Pembayaran.')
                ->assertSee('Konfirmasi Pembayaran')
                ->assertDontSee('belum terhubung ke merchant produksi');

            $this->post(route('user.bengkel.pembayaran.simulasi', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'qris'])
                ->assertRedirect(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]));

            $tenant->run(function () use ($invoice, $partId): void {
                $sale = DB::table('sales')->where('invoice_number', $invoice)->first();
                $this->assertSame('completed', $sale->status);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $sale->id,
                    'payment_method' => 'qris',
                    'status' => 'completed',
                ]);
                $this->assertDatabaseHas('spare_parts', ['id' => $partId, 'stock' => 1]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_customer_cannot_confirm_digital_payment_when_no_provider_is_configured(): void
    {
        config([
            'services.qris.sandbox_enabled' => true,
            'services.qris.fake_unavailable' => false,
        ]);
        $tenant = $this->createTenantForMainAccount('081298765438');
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 2);
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        try {
            $response = $this->actingAs($customer)->post(
                route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]),
                [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 1],
                    ],
                    'payment_method' => 'qris',
                    'fulfillment_method' => 'pickup',
                ],
            );
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
            config(['services.qris.sandbox_enabled' => false]);

            $this->actingAs($customer)
                ->get(route('user.bengkel.pembayaran', [
                    'id' => $tenant->getTenantKey(),
                    'invoice' => $invoice,
                ]))
                ->assertOk()
                ->assertSee('Pembayaran digital belum tersedia karena penyedia pembayaran belum dikonfigurasi.')
                ->assertSee('Bayar di Tempat / Ambil di Toko')
                ->assertDontSee('Virtual Account BCA');

            $this->post(route('user.bengkel.pembayaran.metode', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'va_bca'])
                ->assertSessionHasErrors('payment_method');

            $this->post(route('user.bengkel.pembayaran.simulasi', [
                'id' => $tenant->getTenantKey(),
                'invoice' => $invoice,
            ]), ['payment_method' => 'qris'])
                ->assertNotFound();

            $tenant->run(function () use ($invoice, $partId): void {
                $sale = DB::table('sales')->where('invoice_number', $invoice)->first();
                $this->assertSame('pending', $sale->status);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $sale->id,
                    'status' => 'pending',
                ]);
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $partId,
                    'stock' => 2,
                ]);
                $this->assertDatabaseCount('inventory_movements', 0);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_confirmation_keeps_stock_and_payment_pending_when_physical_stock_is_insufficient(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765433');
        $owner = auth()->user();
        $this->configureMarketplace($tenant);
        $partId = $this->createPart($tenant, 3);
        $customer = User::factory()->create(['role' => 'Pelanggan']);

        try {
            $response = $this->actingAs($customer)->post(
                route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]),
                [
                    'items' => [
                        ['part_id' => $partId, 'quantity' => 2],
                    ],
                    'payment_method' => 'cash',
                    'fulfillment_method' => 'pickup',
                ],
            );
            $invoice = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
            $saleId = $tenant->run(function () use ($invoice, $partId): int {
                DB::table('spare_parts')->where('id', $partId)->update(['stock' => 1]);

                return (int) DB::table('sales')->where('invoice_number', $invoice)->value('id');
            });
            $this->actingAs($owner)
                ->post(route('owner.kasir.pesanan.confirm', ['sale' => $saleId]))
                ->assertSessionHasErrors('payment');

            $tenant->run(function () use ($partId, $saleId): void {
                $this->assertDatabaseHas('spare_parts', [
                    'id' => $partId,
                    'stock' => 1,
                ]);
                $this->assertDatabaseHas('sales', [
                    'id' => $saleId,
                    'status' => 'pending',
                ]);
                $this->assertDatabaseHas('payments', [
                    'sale_id' => $saleId,
                    'status' => 'pending',
                ]);
                $this->assertDatabaseMissing('inventory_movements', [
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                ]);
            });
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    public function test_owner_can_save_marketplace_settings_but_cashier_cannot_edit_them(): void
    {
        $tenant = $this->createTenantForMainAccount('081298765434');
        $cashier = User::factory()->create([
            'role' => 'Kasir',
            'tenant_id' => $tenant->getTenantKey(),
        ]);

        try {
            $this->get(route('owner.settings'))->assertOk();
            $this->put(route('owner.settings.update'), [
                'address' => 'Jl. Bengkel No. 1',
                'city' => 'Surabaya',
                'payment_methods' => ['bank_transfer', 'qris'],
                'payment_instructions' => [
                    'bank_transfer' => 'Transfer ke rekening bengkel.',
                    'qris' => 'Bayar dengan QRIS yang ditampilkan di kasir.',
                ],
                'fulfillment_modes' => ['pickup', 'delivery'],
                'fulfillment_fees' => [
                    'delivery' => 10000,
                    'shipping' => 0,
                ],
            ])
                ->assertRedirect(route('owner.settings'))
                ->assertSessionHas('success');

            $savedTenant = Tenant::query()->findOrFail($tenant->getTenantKey());
            $this->assertSame('Jl. Bengkel No. 1', $savedTenant->getAttribute('address'));
            $this->assertSame('Surabaya', $savedTenant->getAttribute('city'));
            $profile = $savedTenant->run(fn () => DB::connection('tenant')->table('workshop_settings')->where('id', 1)->first());
            $this->assertSame('Jl. Bengkel No. 1', $profile->address);
            $this->assertSame('Surabaya', $profile->city);
            $this->assertSame(
                ['bank_transfer', 'qris'],
                array_column($savedTenant->getAttribute('payment_methods'), 'key'),
            );
            $this->assertSame(['pickup', 'delivery'], $savedTenant->getAttribute('fulfillment_modes'));
            $this->assertSame(10000, $savedTenant->getAttribute('fulfillment_fees')['delivery']);

            $this->put(route('owner.settings.update'), [
                'address' => 'Alamat yang tidak boleh tersimpan',
                'payment_methods' => ['qris'],
                'payment_instructions' => ['qris' => ' '],
                'fulfillment_modes' => ['pickup'],
            ])->assertSessionHasErrors('payment_instructions.qris');
            $this->assertSame('Jl. Bengkel No. 1', Tenant::query()
                ->findOrFail($tenant->getTenantKey())
                ->getAttribute('address'));

            $this->actingAs($cashier)
                ->get(route('owner.settings'))
                ->assertForbidden();
        } finally {
            tenancy()->end();
            DB::purge('tenant');
            $tenant->delete();
        }
    }

    private function configureMarketplace(Tenant $tenant): void
    {
        $tenant->setAttribute('address', 'Jl. Bengkel Marketplace No. 1');
        $tenant->setAttribute('payment_methods', [
            [
                'key' => 'bank_transfer',
                'label' => 'Transfer bank',
                'instructions' => 'Transfer ke rekening marketplace.',
            ],
            [
                'key' => 'qris',
                'label' => 'QRIS manual',
                'instructions' => 'Bayar dengan QRIS di bengkel.',
            ],
            [
                'key' => 'cash',
                'label' => 'Tunai saat ambil',
                'instructions' => 'Bayar tunai saat mengambil barang.',
            ],
        ]);
        $tenant->setAttribute('fulfillment_modes', ['pickup', 'shipping']);
        $tenant->setAttribute('fulfillment_fees', [
            'pickup' => 0,
            'delivery' => 10000,
            'shipping' => 5000,
        ]);
        $tenant->save();
    }

    private function createPart(Tenant $tenant, int $stock, string $name = 'Kampas Rem Marketplace'): int
    {
        return $tenant->run(fn (): int => DB::table('spare_parts')->insertGetId([
            'sku' => 'MARKETPLACE-PART-001',
            'name' => $name,
            'stock' => $stock,
            'price' => 75000,
            'category' => 'Rem',
            'unit' => 'set',
            'minimum_stock' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function createTenantForMainAccount(string $phone): Tenant
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $suffix = substr($digits, -6);

        $this->post(route('register.proses'), [
            'username' => 'marketowner'.$suffix,
            'name' => 'Pemilik Marketplace '.$suffix,
            'contact' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('user.menu'));

        $registrationResponse = $this->post(route('tenant.store'), [
            'tenant_name' => 'Bengkel Marketplace '.$suffix,
            'subdomain' => 'marketplace-'.$suffix,
            'owner_name' => 'Pemilik Marketplace '.$suffix,
            'owner_email' => 'marketowner'.$suffix.'@example.test',
            'owner_password' => 'password123',
            'owner_password_confirmation' => 'password123',
            'phone' => $digits,
            'address' => 'Jalan Marketplace No. 1',
            'city' => 'Jakarta',
            'package' => 'starter',
        ]);
        $tenantId = basename((string) parse_url($registrationResponse->headers->get('Location'), PHP_URL_PATH));
        $registrationResponse->assertRedirect(route('tenant.payment.show', ['tenant' => $tenantId]));
        $this->post(route('tenant.payment.simulate', ['tenant' => $tenantId]), [
            'payment_method' => 'qris',
        ])->assertRedirect(route('owner.home'));

        return Tenant::query()->findOrFail(auth()->user()->tenant_id);
    }
}
