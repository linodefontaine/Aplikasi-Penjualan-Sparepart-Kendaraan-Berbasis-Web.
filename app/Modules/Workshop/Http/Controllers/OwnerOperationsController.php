<?php

namespace App\Modules\Workshop\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Modules\Platform\Services\TenantPackageCatalog;
use App\Modules\Platform\Services\TenantProfileSynchronizer;
use App\Modules\Workshop\Payments\DemoPaymentMethods;
use App\Modules\Workshop\Payments\Exceptions\GatewayUnavailableException;
use App\Modules\Workshop\Payments\PaymentService;
use App\Modules\Workshop\Services\ServiceReminderService;
use App\Modules\Workshop\Services\WorkOrderInvoiceService;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OwnerOperationsController extends Controller
{
    private const PAYMENT_OPTIONS = [
        'cash' => 'Tunai saat ambil',
        'bank_transfer' => 'Transfer bank',
        'qris' => 'QRIS manual',
        'e_wallet' => 'E-wallet',
    ];

    private const FULFILLMENT_OPTIONS = [
        'pickup' => 'Ambil di bengkel',
        'delivery' => 'Diantar bengkel',
        'shipping' => 'Dikirim paket',
    ];

    public function settings(): View
    {
        $tenant = $this->currentTenant();

        return view('tenant.settings', [
            'tenant' => $tenant,
            'paymentOptions' => self::PAYMENT_OPTIONS,
            'fulfillmentOptions' => self::FULFILLMENT_OPTIONS,
            'paymentMethods' => $tenant->getAttribute('payment_methods') ?? [],
            'fulfillmentModes' => $tenant->getAttribute('fulfillment_modes') ?? ['pickup'],
            'fulfillmentFees' => $tenant->getAttribute('fulfillment_fees') ?? [],
            'bannerUrl' => $tenant->getAttribute('banner_path')
                ? Storage::disk('public')->url($tenant->getAttribute('banner_path'))
                : null,
        ]);
    }

    public function updateSettings(Request $request, TenantProfileSynchronizer $profileSynchronizer): RedirectResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:120'],
            'payment_methods' => ['required', 'array', 'min:1', 'max:4'],
            'payment_methods.*' => ['required', Rule::in(array_keys(self::PAYMENT_OPTIONS)), 'distinct'],
            'payment_instructions' => ['required', 'array'],
            'payment_instructions.cash' => ['nullable', 'string', 'max:500'],
            'payment_instructions.bank_transfer' => ['nullable', 'string', 'max:500'],
            'payment_instructions.qris' => ['nullable', 'string', 'max:500'],
            'payment_instructions.e_wallet' => ['nullable', 'string', 'max:500'],
            'fulfillment_modes' => ['required', 'array', 'min:1', 'max:3'],
            'fulfillment_modes.*' => ['required', Rule::in(array_keys(self::FULFILLMENT_OPTIONS)), 'distinct'],
            'fulfillment_fees.delivery' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'fulfillment_fees.shipping' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'banner' => ['nullable', 'image', 'max:2048'],
        ]);

        $paymentMethods = [];
        foreach ($validated['payment_methods'] as $key) {
            $instructions = trim((string) ($validated['payment_instructions'][$key] ?? ''));
            if ($instructions === '') {
                throw ValidationException::withMessages([
                    "payment_instructions.{$key}" => 'Petunjuk pembayaran wajib diisi untuk metode yang dipilih.',
                ]);
            }

            $paymentMethods[] = [
                'key' => $key,
                'label' => self::PAYMENT_OPTIONS[$key],
                'instructions' => $instructions,
            ];
        }

        $tenant = $this->currentTenant();
        $tenant->setAttribute('address', trim($validated['address']));
        if (array_key_exists('city', $validated)) {
            $tenant->setAttribute('city', trim((string) $validated['city']));
        }
        $tenant->setAttribute('payment_methods', $paymentMethods);
        $tenant->setAttribute('fulfillment_modes', array_values($validated['fulfillment_modes']));
        $tenant->setAttribute('fulfillment_fees', [
            'pickup' => 0,
            'delivery' => (float) ($validated['fulfillment_fees']['delivery'] ?? 0),
            'shipping' => (float) ($validated['fulfillment_fees']['shipping'] ?? 0),
        ]);
        $previousBannerPath = $tenant->getAttribute('banner_path');
        if ($request->hasFile('banner')) {
            $tenant->setAttribute('banner_path', $this->storePublicImage($request, 'banner', 'bengkels'));
        }
        $tenant->save();
        $profileSynchronizer->sync($tenant, $request->user());
        $this->deleteReplacedImage($previousBannerPath, $tenant->getAttribute('banner_path'));

        return redirect()->route('owner.settings')->with('success', 'Alamat dan pengaturan pesanan berhasil disimpan.');
    }

    public function queue(): View
    {
        $tenant = $this->currentTenant();

        $data = $tenant->run(function (): array {
            $statusCounts = DB::table('work_orders')
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $ordersByStatus = [];
            foreach (['waiting', 'in_progress', 'completed'] as $status) {
                $ordersByStatus[$status] = DB::table('work_orders')
                    ->join('customers', 'customers.id', '=', 'work_orders.customer_id')
                    ->join('vehicles', 'vehicles.id', '=', 'work_orders.vehicle_id')
                    ->leftJoin('employees', 'employees.id', '=', 'work_orders.mechanic_id')
                    ->where('work_orders.status', $status)
                    ->latest('work_orders.created_at')
                    ->limit(50)
                    ->get([
                        'work_orders.id',
                        'work_orders.work_order_number',
                        'work_orders.status',
                        'work_orders.complaint',
                        'work_orders.created_at',
                        'work_orders.completed_at',
                        'customers.name as customer_name',
                        'vehicles.license_plate',
                        'vehicles.brand as vehicle_brand',
                        'vehicles.model as vehicle_model',
                        'employees.name as mechanic_name',
                    ]);
            }

            return compact('statusCounts', 'ordersByStatus');
        });

        return view('tenant.antrean', [
            'tenantName' => $tenant->getAttribute('tenant_name'),
            ...$data,
        ]);
    }

    public function pos(): View
    {
        $tenant = $this->currentTenant();

        $data = $tenant->run(function (): array {
            $pendingOrders = DB::table('sales')
                ->join('customers', 'customers.id', '=', 'sales.customer_id')
                ->join('payments', 'payments.sale_id', '=', 'sales.id')
                ->where('sales.status', 'pending')
                ->whereNotNull('sales.fulfillment_method')
                ->whereNotNull('customers.central_user_id')
                ->where('payments.status', 'pending')
                ->latest('sales.created_at')
                ->limit(30)
                ->get([
                    'sales.id',
                    'sales.invoice_number',
                    'sales.total',
                    'sales.fulfillment_method',
                    'sales.delivery_address',
                    'sales.fulfillment_fee',
                    'sales.created_at',
                    'customers.name as customer_name',
                    'customers.phone as customer_phone',
                    'payments.payment_method',
                ]);
            $pendingOrderItems = DB::table('sale_items')
                ->whereIn('sale_id', $pendingOrders->pluck('id'))
                ->get(['sale_id', 'item_name', 'quantity', 'subtotal'])
                ->groupBy('sale_id');
            $pendingInvoices = DB::table('sales')
                ->join('payments', 'payments.sale_id', '=', 'sales.id')
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->leftJoin('work_orders', 'work_orders.id', '=', 'sales.work_order_id')
                ->where('sales.status', 'pending')
                ->where('payments.status', 'pending')
                ->where(function (Builder $query): void {
                    $query->whereNull('sales.fulfillment_method')
                        ->orWhereNull('customers.central_user_id');
                })
                ->latest('sales.created_at')
                ->limit(30)
                ->get([
                    'sales.id',
                    'sales.invoice_number',
                    'sales.total',
                    'sales.created_at',
                    'customers.name as customer_name',
                    'work_orders.work_order_number',
                    'payments.payment_method',
                ]);
            $pendingInvoiceItems = DB::table('sale_items')
                ->whereIn('sale_id', $pendingInvoices->pluck('id'))
                ->get(['sale_id', 'item_name', 'quantity', 'subtotal'])
                ->groupBy('sale_id');

            return [
                'parts' => DB::table('spare_parts')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->limit(100)
                    ->get(['id', 'sku', 'name', 'stock', 'price', 'unit']),
                'services' => DB::table('service_catalog')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->limit(100)
                    ->get(['id', 'service_code', 'name', 'price', 'estimated_duration_minutes']),
                'customers' => DB::table('customers')
                    ->orderBy('name')
                    ->limit(100)
                    ->get(['id', 'name', 'phone']),
                'vehicles' => DB::table('vehicles')
                    ->join('customers', 'customers.id', '=', 'vehicles.customer_id')
                    ->orderBy('customers.name')
                    ->limit(200)
                    ->get([
                        'vehicles.id',
                        'vehicles.customer_id',
                        'vehicles.license_plate',
                        'vehicles.brand',
                        'vehicles.model',
                        'vehicles.odometer',
                        'customers.name as customer_name',
                    ]),
                'pendingOrders' => $pendingOrders,
                'pendingOrderItems' => $pendingOrderItems,
                'pendingInvoices' => $pendingInvoices,
                'pendingInvoiceItems' => $pendingInvoiceItems,
                'recentSales' => DB::table('sales')
                    ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                    ->leftJoin('payments', 'payments.sale_id', '=', 'sales.id')
                    ->latest('sales.created_at')
                    ->limit(10)
                    ->get([
                        'sales.invoice_number',
                        'sales.status',
                        'sales.total',
                        'sales.sold_at',
                        'customers.name as customer_name',
                        'payments.payment_method',
                        'payments.status as payment_status',
                    ]),
            ];
        });

        return view('tenant.kasir', [
            'tenantName' => $tenant->getAttribute('tenant_name'),
            'checkoutIdempotencyKey' => (string) Str::uuid(),
            'sandboxEnabled' => (bool) config('services.qris.sandbox_enabled'),
            ...$data,
        ]);
    }

    public function checkout(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'checkout_idempotency_key' => ['required', 'uuid'],
            'customer_id' => ['nullable', 'integer'],
            'vehicle_id' => ['nullable', 'integer'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', ...DemoPaymentMethods::ONLINE_METHODS])],
            'amount_paid' => ['nullable', 'required_if:payment_method,cash,transfer', 'numeric', 'min:0'],
            'bank_code' => [
                Rule::requiredIf($request->input('payment_method') === 'transfer'),
                'nullable',
                Rule::in(array_keys(config('services.bank_transfer.banks', []))),
            ],
            'parts' => ['nullable', 'array', 'max:40'],
            'parts.*' => ['integer'],
            'part_quantities' => ['nullable', 'array'],
            'part_quantities.*' => ['integer', 'between:1,1000'],
            'services' => ['nullable', 'array', 'max:40'],
            'services.*' => ['integer'],
        ]);
        $paymentMethod = $validated['payment_method'];
        $isDeferredPayment = in_array($paymentMethod, DemoPaymentMethods::ONLINE_METHODS, true);
        if ($isDeferredPayment && ! config('services.qris.sandbox_enabled')) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran digital belum tersedia karena penyedia pembayaran belum dikonfigurasi.',
            ]);
        }

        $checkoutIdempotencyKey = $validated['checkout_idempotency_key'];
        $payloadForHash = [
            'customer_id' => $validated['customer_id'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'odometer' => $validated['odometer'] ?? null,
            'payment_method' => $paymentMethod,
            'amount_paid' => $isDeferredPayment
                ? null
                : number_format((float) $validated['amount_paid'], 2, '.', ''),
            'bank_code' => $validated['bank_code'] ?? null,
            'parts' => collect($validated['parts'] ?? [])
                ->map(fn ($partId): int => (int) $partId)
                ->sort()
                ->values()
                ->all(),
            'part_quantities' => collect($validated['part_quantities'] ?? [])
                ->map(fn ($quantity): int => (int) $quantity)
                ->sortKeys()
                ->all(),
            'services' => collect($validated['services'] ?? [])
                ->map(fn ($serviceId): int => (int) $serviceId)
                ->unique()
                ->sort()
                ->values()
                ->all(),
        ];
        $checkoutPayloadHash = hash('sha256', json_encode($payloadForHash, JSON_THROW_ON_ERROR));
        $tenant = $this->currentTenant();

        try {
            $checkout = $tenant->run(function () use (
                $validated,
                $request,
                $paymentMethod,
                $isDeferredPayment,
                $checkoutIdempotencyKey,
                $checkoutPayloadHash,
            ): array {
                return DB::transaction(function () use (
                    $validated,
                    $request,
                    $paymentMethod,
                    $isDeferredPayment,
                    $checkoutIdempotencyKey,
                    $checkoutPayloadHash,
                ): array {
                    $existingSale = DB::table('sales')
                        ->where('checkout_idempotency_key', $checkoutIdempotencyKey)
                        ->first();

                    if ($existingSale !== null) {
                        if (! hash_equals((string) $existingSale->checkout_payload_hash, $checkoutPayloadHash)) {
                            throw ValidationException::withMessages([
                                'checkout_idempotency_key' => 'Kunci checkout sudah digunakan untuk data transaksi lain.',
                            ]);
                        }

                        $existingPayment = DB::table('payments')
                            ->where('sale_id', $existingSale->id)
                            ->first();
                        abort_if($existingPayment === null, 500);

                        return [
                            'sale_id' => (int) $existingSale->id,
                            'invoice_number' => $existingSale->invoice_number,
                            'payment_id' => (int) $existingPayment->id,
                            'payment_method' => $existingPayment->payment_method,
                        ];
                    }

                    $selectedParts = [];
                    foreach ($validated['parts'] ?? [] as $partId) {
                        $selectedParts[$partId] = ($selectedParts[$partId] ?? 0)
                            + (int) ($validated['part_quantities'][(string) $partId] ?? 1);
                    }
                    $selectedServices = array_unique($validated['services'] ?? []);
                    ksort($selectedParts, SORT_NUMERIC);
                    sort($selectedServices, SORT_NUMERIC);

                    if ($selectedParts === [] && $selectedServices === []) {
                        throw ValidationException::withMessages([
                            'parts' => 'Pilih minimal satu sparepart atau jasa servis.',
                        ]);
                    }

                    $customerId = $validated['customer_id'] ?? null;
                    if ($customerId !== null && ! DB::table('customers')->where('id', $customerId)->exists()) {
                        throw ValidationException::withMessages([
                            'customer_id' => 'Pelanggan tidak ditemukan di bengkel ini.',
                        ]);
                    }

                    $vehicleId = $validated['vehicle_id'] ?? null;
                    $odometer = $validated['odometer'] ?? null;
                    if ($vehicleId !== null) {
                        $vehicle = DB::table('vehicles')
                            ->where('id', $vehicleId)
                            ->where('customer_id', $customerId)
                            ->lockForUpdate()
                            ->first();
                        if ($customerId === null || $vehicle === null) {
                            throw ValidationException::withMessages([
                                'vehicle_id' => 'Kendaraan harus terdaftar untuk pelanggan yang dipilih.',
                            ]);
                        }

                        if ($odometer !== null && (int) $odometer < (int) $vehicle->odometer) {
                            throw ValidationException::withMessages([
                                'odometer' => 'Odometer tidak boleh lebih rendah dari catatan kendaraan.',
                            ]);
                        }

                        $odometer = $odometer === null ? (int) $vehicle->odometer : (int) $odometer;
                        if ($odometer > (int) $vehicle->odometer) {
                            DB::table('vehicles')->where('id', $vehicleId)->update([
                                'odometer' => $odometer,
                                'updated_at' => now(),
                            ]);
                        }
                    } elseif ($odometer !== null) {
                        throw ValidationException::withMessages([
                            'vehicle_id' => 'Pilih kendaraan untuk mencatat odometer servis.',
                        ]);
                    }

                    $lineItems = [];
                    foreach ($selectedParts as $partId => $quantity) {
                        $part = DB::table('spare_parts')
                            ->where('id', $partId)
                            ->where('is_active', true)
                            ->lockForUpdate()
                            ->first();

                        if ($part === null) {
                            throw ValidationException::withMessages([
                                'parts' => 'Sparepart tidak tersedia atau stoknya tidak mencukupi.',
                            ]);
                        }

                        $reservedQuantity = DB::table('sale_items')
                            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                            ->join('customers', 'customers.id', '=', 'sales.customer_id')
                            ->where('sale_items.spare_part_id', $part->id)
                            ->where('sales.status', 'pending')
                            ->whereNotNull('sales.fulfillment_method')
                            ->whereNotNull('customers.central_user_id')
                            ->lockForUpdate()
                            ->get(['sale_items.quantity'])
                            ->sum('quantity');

                        if ((int) $part->stock - (int) $reservedQuantity < $quantity) {
                            throw ValidationException::withMessages([
                                'parts' => 'Sparepart tidak tersedia atau stoknya tidak mencukupi.',
                            ]);
                        }

                        $lineItems[] = [
                            'type' => 'part',
                            'id' => $part->id,
                            'name' => $part->name,
                            'sku' => $part->sku,
                            'quantity' => $quantity,
                            'unit_price' => (float) $part->price,
                        ];
                    }

                    foreach ($selectedServices as $serviceId) {
                        $service = DB::table('service_catalog')
                            ->where('id', $serviceId)
                            ->where('is_active', true)
                            ->first();

                        if ($service === null) {
                            throw ValidationException::withMessages([
                                'services' => 'Jasa servis yang dipilih tidak tersedia.',
                            ]);
                        }

                        $lineItems[] = [
                            'type' => 'service',
                            'id' => $service->id,
                            'name' => $service->name,
                            'sku' => $service->service_code,
                            'quantity' => 1,
                            'unit_price' => (float) $service->price,
                        ];
                    }

                    $total = round(array_sum(array_map(
                        fn (array $item): float => $item['unit_price'] * $item['quantity'],
                        $lineItems,
                    )), 2);
                    $amountPaid = $isDeferredPayment
                        ? 0
                        : round((float) $validated['amount_paid'], 2);

                    if ($paymentMethod === 'qris'
                        && ($total < 1 || round($total, 2) !== round($total, 0))) {
                        throw ValidationException::withMessages([
                            'amount_paid' => 'QRIS membutuhkan total transaksi berupa Rupiah bulat lebih dari nol.',
                        ]);
                    }

                    if (! $isDeferredPayment
                        && ($amountPaid < $total || ($paymentMethod !== 'cash' && $amountPaid !== $total))) {
                        throw ValidationException::withMessages([
                            'amount_paid' => $paymentMethod === 'cash'
                                ? 'Jumlah pembayaran tunai kurang dari total transaksi.'
                                : 'Jumlah transfer harus sama dengan total transaksi.',
                        ]);
                    }

                    $now = now();
                    $invoiceNumber = 'INV-'.Str::upper((string) Str::ulid());
                    $saleId = DB::table('sales')->insertGetId([
                        'invoice_number' => $invoiceNumber,
                        'checkout_idempotency_key' => $checkoutIdempotencyKey,
                        'checkout_payload_hash' => $checkoutPayloadHash,
                        'customer_id' => $customerId,
                        'vehicle_id' => $vehicleId,
                        'odometer' => $odometer,
                        'status' => $isDeferredPayment ? 'pending' : 'completed',
                        'subtotal' => $total,
                        'discount' => 0,
                        'tax' => 0,
                        'total' => $total,
                        'amount_paid' => $amountPaid,
                        'change_due' => $isDeferredPayment ? 0 : round($amountPaid - $total, 2),
                        'sold_at' => $isDeferredPayment ? null : $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    foreach ($lineItems as $item) {
                        DB::table('sale_items')->insert([
                            'sale_id' => $saleId,
                            'spare_part_id' => $item['type'] === 'part' ? $item['id'] : null,
                            'service_id' => $item['type'] === 'service' ? $item['id'] : null,
                            'item_name' => $item['name'],
                            'sku' => $item['sku'],
                            'quantity' => $item['quantity'],
                            'unit_price' => $item['unit_price'],
                            'discount' => 0,
                            'subtotal' => round($item['unit_price'] * $item['quantity'], 2),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        if ($item['type'] === 'part') {
                            $stockBefore = (int) DB::table('spare_parts')
                                ->where('id', $item['id'])
                                ->value('stock');
                            $stockAfter = $stockBefore - $item['quantity'];
                            DB::table('spare_parts')->where('id', $item['id'])->update([
                                'stock' => $stockAfter,
                                'updated_at' => $now,
                            ]);
                            DB::table('inventory_movements')->insert([
                                'spare_part_id' => $item['id'],
                                'movement_type' => 'sale',
                                'quantity' => $item['quantity'],
                                'stock_before' => $stockBefore,
                                'stock_after' => $stockAfter,
                                'reference_type' => 'sale',
                                'reference_id' => $saleId,
                                'central_user_id' => $request->user()->id,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }

                    app(ServiceReminderService::class)->scheduleForSale((int) $saleId);

                    $paymentId = DB::table('payments')->insertGetId([
                        'sale_id' => $saleId,
                        'payment_method' => $paymentMethod,
                        'amount' => $total,
                        'status' => $isDeferredPayment ? 'pending' : 'completed',
                        'reference_number' => null,
                        'paid_at' => $isDeferredPayment ? null : $now,
                        'notes' => $paymentMethod === 'transfer'
                            ? 'Bank pengirim: '.config('services.bank_transfer.banks.'.$validated['bank_code'])
                            : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    return [
                        'sale_id' => $saleId,
                        'invoice_number' => $invoiceNumber,
                        'payment_id' => $paymentId,
                        'payment_method' => $paymentMethod,
                    ];
                }, attempts: 3);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $checkout = $tenant->run(function () use (
                $checkoutIdempotencyKey,
                $checkoutPayloadHash,
                $exception,
            ): array {
                $existingSale = DB::table('sales')
                    ->where('checkout_idempotency_key', $checkoutIdempotencyKey)
                    ->first();
                if ($existingSale === null) {
                    throw $exception;
                }

                if (! hash_equals((string) $existingSale->checkout_payload_hash, $checkoutPayloadHash)) {
                    throw ValidationException::withMessages([
                        'checkout_idempotency_key' => 'Kunci checkout sudah digunakan untuk data transaksi lain.',
                    ]);
                }

                $existingPayment = DB::table('payments')
                    ->where('sale_id', $existingSale->id)
                    ->first();
                abort_if($existingPayment === null, 500);

                return [
                    'sale_id' => (int) $existingSale->id,
                    'invoice_number' => $existingSale->invoice_number,
                    'payment_id' => (int) $existingPayment->id,
                    'payment_method' => $existingPayment->payment_method,
                ];
            });
        }

        if (in_array($checkout['payment_method'], DemoPaymentMethods::ONLINE_METHODS, true)) {
            if ($checkout['payment_method'] === 'qris') {
                try {
                    $tenant->run(fn () => $paymentService->createQrisAttempt($checkout['payment_id']));
                } catch (GatewayUnavailableException $exception) {
                    report($exception);

                    return redirect()
                        ->route('owner.kasir.payment.show', ['invoice' => $checkout['invoice_number']])
                        ->with('error', 'Metode QRIS tidak merespons. Silakan buat tagihan kembali.');
                }
            }

            return redirect()
                ->route('owner.kasir.payment.show', ['invoice' => $checkout['invoice_number']])
                ->with('success', 'Transaksi menunggu pembayaran.');
        }

        return redirect()->route('owner.kasir')
            ->with('success', "Transaksi {$checkout['invoice_number']} berhasil dicatat.");
    }

    public function confirmMarketplacePayment(int $saleId, PaymentService $paymentService): RedirectResponse
    {
        $tenant = $this->currentTenant();

        $tenant->run(function () use ($saleId, $paymentService): void {
            DB::transaction(function () use ($saleId, $paymentService): void {
                $sale = DB::table('sales')
                    ->join('customers', 'customers.id', '=', 'sales.customer_id')
                    ->where('sales.id', $saleId)
                    ->where('sales.status', 'pending')
                    ->whereNotNull('sales.fulfillment_method')
                    ->whereNotNull('customers.central_user_id')
                    ->select('sales.*')
                    ->lockForUpdate()
                    ->first();
                abort_if($sale === null, 404);

                $hasSpareParts = DB::table('sale_items')
                    ->where('sale_id', $saleId)
                    ->whereNotNull('spare_part_id')
                    ->exists();
                abort_unless($hasSpareParts, 404);

                $paymentService->confirmPendingSalePayment($saleId, (int) auth()->id());
            }, attempts: 3);
        });

        return redirect()->route('owner.kasir')->with('success', 'Pembayaran dikonfirmasi dan stok telah diperbarui.');
    }

    public function confirmPendingPayment(int $saleId, PaymentService $paymentService): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $tenant->run(fn () => $paymentService->confirmPendingSalePayment($saleId, (int) auth()->id()));

        return redirect()->route('owner.kasir')->with('success', 'Pembayaran diterima dan transaksi telah dilunasi.');
    }

    public function stock(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $tenant = $this->currentTenant();

        $data = $tenant->run(function () use ($search): array {
            $parts = DB::table('spare_parts')
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(function (object $part): object {
                    $part->imageUrl = $part->image_path
                        ? Storage::disk('public')->url($part->image_path)
                        : null;

                    return $part;
                });

            return [
                'parts' => $parts,
                'totalParts' => DB::table('spare_parts')->count(),
                'lowStockCount' => DB::table('spare_parts')
                    ->whereColumn('stock', '<=', 'minimum_stock')
                    ->where('stock', '>', 0)
                    ->count(),
                'outOfStockCount' => DB::table('spare_parts')->where('stock', '<=', 0)->count(),
                'stockValue' => DB::table('spare_parts')->sum(DB::raw('stock * price')),
            ];
        });

        return view('tenant.stok', [
            'tenantName' => $tenant->getAttribute('tenant_name'),
            'search' => $search,
            ...$data,
        ]);
    }

    public function people(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $tenant = $this->currentTenant();

        $data = $tenant->run(function () use ($search): array {
            $customers = DB::table('customers')
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('customers.name', 'like', "%{$search}%")
                            ->orWhere('customers.phone', 'like', "%{$search}%")
                            ->orWhereIn('customers.id', DB::table('vehicles')
                                ->select('customer_id')
                                ->where('license_plate', 'like', "%{$search}%"));
                    });
                })
                ->addSelect([
                    'customers.id',
                    'customers.name',
                    'customers.phone',
                    'vehicles_count' => DB::table('vehicles')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('vehicles.customer_id', 'customers.id'),
                ])
                ->latest('customers.id')
                ->paginate(20)
                ->withQueryString();

            return [
                'customers' => $customers,
                'customerCount' => DB::table('customers')->count(),
                'completedWorkOrderCount' => DB::table('work_orders')
                    ->where('status', 'completed')
                    ->count(),
                'completedServiceRevenue' => DB::table('work_order_services')
                    ->join('work_orders', 'work_orders.id', '=', 'work_order_services.work_order_id')
                    ->where('work_orders.status', 'completed')
                    ->sum('work_order_services.subtotal'),
                'mechanics' => DB::table('employees')
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->paginate(20, ['*'], 'mechanics_page'),
                'mechanicCount' => DB::table('employees')->where('status', 'active')->count(),
            ];
        });

        return view('tenant.mekanik', [
            'tenantName' => $tenant->getAttribute('tenant_name'),
            'search' => $search,
            ...$data,
        ]);
    }

    public function reminders(ServiceReminderService $serviceReminderService): View
    {
        $tenant = $this->currentTenant();

        $data = $tenant->run(function () use ($serviceReminderService): array {
            $serviceReminderService->refreshStatuses();

            return [
                'overdueCount' => DB::table('service_reminders')
                    ->where('status', 'overdue')
                    ->count(),
                'dueSoonCount' => DB::table('service_reminders')
                    ->where('status', 'due_soon')
                    ->count(),
                'scheduledCount' => DB::table('service_reminders')
                    ->where('status', 'upcoming')
                    ->count(),
                'customers' => DB::table('customers')
                    ->orderBy('name')
                    ->limit(200)
                    ->get(['id', 'name', 'phone']),
                'vehicles' => DB::table('vehicles')
                    ->join('customers', 'customers.id', '=', 'vehicles.customer_id')
                    ->orderBy('customers.name')
                    ->limit(200)
                    ->get([
                        'vehicles.id',
                        'vehicles.customer_id',
                        'vehicles.license_plate',
                        'vehicles.brand',
                        'vehicles.model',
                        'customers.name as customer_name',
                    ]),
                'reminders' => DB::table('service_reminders')
                    ->join('customers', 'customers.id', '=', 'service_reminders.customer_id')
                    ->leftJoin('vehicles', 'vehicles.id', '=', 'service_reminders.vehicle_id')
                    ->where('service_reminders.status', '!=', 'completed')
                    ->orderByRaw('COALESCE(service_reminders.next_service_date, service_reminders.due_date)')
                    ->paginate(20, [
                        'service_reminders.id',
                        'service_reminders.service_id',
                        'service_reminders.service_type',
                        'service_reminders.next_service_date',
                        'service_reminders.next_odometer_target',
                        'service_reminders.last_odometer',
                        'service_reminders.notes',
                        'service_reminders.due_date',
                        'service_reminders.status',
                        'service_reminders.message',
                        'service_reminders.sent_at',
                        'customers.name as customer_name',
                        'customers.phone as customer_phone',
                        'vehicles.brand as vehicle_brand',
                        'vehicles.model as vehicle_model',
                        'vehicles.license_plate',
                    ]),
            ];
        });

        return view('tenant.pengingat', [
            'tenantName' => $tenant->getAttribute('tenant_name'),
            'tenantId' => $tenant->getTenantKey(),
            ...$data,
        ]);
    }

    public function storeEmployee(Request $request, TenantPackageCatalog $packageCatalog): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $packageName = $tenant->getAttribute('package');

        $tenant->run(function () use ($request, $packageCatalog, $packageName): void {
            $validated = $request->validate([
                'employee_code' => ['nullable', 'string', 'max:255', Rule::unique('employees', 'employee_code')],
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'position' => ['required', 'string', 'max:100'],
                'specialization' => ['nullable', 'string', 'max:255'],
            ]);

            $positionType = str_contains(mb_strtolower($validated['position']), 'kasir')
                ? 'kasir'
                : 'mekanik';
            $employeeLimit = $packageCatalog->limitForPosition($packageName, $validated['position']);

            $activeEmployees = DB::table('employees')->where('status', 'active');
            $activeEmployees->where(function ($query) use ($positionType): void {
                if ($positionType === 'kasir') {
                    $query->whereRaw('LOWER(position) LIKE ?', ['%kasir%'])
                        ->orWhereRaw('LOWER(position) LIKE ?', ['%cashier%']);
                } else {
                    $query->whereRaw('LOWER(position) LIKE ?', ['%mekanik%'])
                        ->orWhereRaw('LOWER(position) LIKE ?', ['%mechanic%']);
                }
            });

            if ($employeeLimit !== null && $activeEmployees->count() >= $employeeLimit) {
                throw ValidationException::withMessages([
                    'name' => sprintf(
                        'Paket %s membatasi maksimal %d karyawan/mekanik aktif.',
                        ucfirst($packageName),
                        $employeeLimit,
                        $positionType,
                    ),
                ]);
            }

            DB::table('employees')->insert([
                ...$validated,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('owner.mekanik')->with('success', 'Data mekanik berhasil ditambahkan.');
    }

    public function storeReminder(Request $request): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $tenant->run(function () use ($request): void {
            $validated = $request->validate([
                'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
                'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')],
                'service_type' => ['nullable', 'string', 'max:100'],
                'last_service_date' => ['nullable', 'date'],
                'last_odometer' => ['nullable', 'integer', 'min:0'],
                'next_service_date' => ['nullable', 'required_without:due_date', 'date', 'after_or_equal:today'],
                'next_odometer_target' => ['nullable', 'integer', 'min:0'],
                'due_date' => ['nullable', 'required_without:next_service_date', 'date', 'after_or_equal:today'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'message' => ['nullable', 'string', 'max:2000'],
            ]);

            if (! empty($validated['vehicle_id'])
                && ! DB::table('vehicles')
                    ->where('id', $validated['vehicle_id'])
                    ->where('customer_id', $validated['customer_id'])
                    ->exists()) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Kendaraan yang dipilih bukan milik pelanggan tersebut.',
                ]);
            }

            $customerUserId = DB::table('customers')
                ->where('id', $validated['customer_id'])
                ->value('central_user_id');
            $nextServiceDate = $validated['next_service_date'] ?? $validated['due_date'];
            $serviceType = trim((string) ($validated['service_type'] ?? '')) ?: 'Servis Berkala';

            DB::table('service_reminders')->insert([
                'customer_id' => $validated['customer_id'],
                'user_id' => $customerUserId,
                'vehicle_id' => $validated['vehicle_id'] ?? null,
                'service_type' => $serviceType,
                'last_service_date' => $validated['last_service_date'] ?? null,
                'last_odometer' => $validated['last_odometer'] ?? null,
                'next_service_date' => $nextServiceDate,
                'next_odometer_target' => $validated['next_odometer_target'] ?? null,
                'due_date' => $nextServiceDate,
                'channel' => 'whatsapp',
                'status' => 'upcoming',
                'message' => $validated['message'] ?? $validated['notes'] ?? null,
                'notes' => $validated['notes'] ?? $validated['message'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('owner.pengingat')
            ->with('success', 'Pengingat berhasil dijadwalkan. Pesan belum dikirim otomatis.');
    }

    public function completeReminder(int $reminderId): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $tenant->run(function () use ($reminderId): void {
            $updated = DB::table('service_reminders')
                ->where('id', $reminderId)
                ->where('status', '!=', 'completed')
                ->update([
                    'status' => 'completed',
                    'updated_at' => now(),
                ]);
            abort_if($updated === 0, 404);
        });

        return redirect()->route('owner.pengingat')->with('success', 'Pengingat ditandai sudah diservis.');
    }

    public function storePart(Request $request): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $request->merge(['sku' => Str::upper(trim((string) $request->input('sku', '')))]);
        $validated = $tenant->run(fn (): array => $request->validate([
            'sku' => ['required', 'string', 'max:255', Rule::unique('spare_parts', 'sku')],
            'name' => ['required', 'string', 'max:255'],
            'stock' => ['required', 'integer', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]));
        $imagePath = $request->hasFile('image')
            ? $this->storePublicImage($request, 'image', 'spareparts')
            : null;

        $tenant->run(function () use ($validated, $request, $imagePath): void {
            DB::transaction(function () use ($validated, $request, $imagePath): void {
                $stock = (int) $validated['stock'];
                $partId = DB::table('spare_parts')->insertGetId([
                    'sku' => Str::upper(trim($validated['sku'])),
                    'name' => trim($validated['name']),
                    'stock' => $stock,
                    'purchase_price' => $validated['purchase_price'] ?? 0,
                    'price' => $validated['price'],
                    'category' => $validated['category'] ?? null,
                    'unit' => $validated['unit'],
                    'minimum_stock' => $validated['minimum_stock'],
                    'location' => $validated['location'] ?? null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'image_path' => $imagePath,
                ]);

                if ($stock > 0) {
                    DB::table('inventory_movements')->insert([
                        'spare_part_id' => $partId,
                        'movement_type' => 'initial_stock',
                        'quantity' => $stock,
                        'stock_before' => 0,
                        'stock_after' => $stock,
                        'central_user_id' => $request->user()->id,
                        'notes' => 'Stok awal saat barang ditambahkan.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        });

        return redirect()->route('owner.stok')->with('success', 'Sparepart berhasil ditambahkan.');
    }

    public function updatePart(Request $request, int $partId): RedirectResponse
    {
        $tenant = $this->currentTenant();
        $validated = $tenant->run(fn (): array => $request->validate([
            'sku' => ['required', 'string', 'max:255', Rule::unique('spare_parts', 'sku')->ignore($partId)],
            'name' => ['required', 'string', 'max:255'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]));
        $imagePath = $request->hasFile('image')
            ? $this->storePublicImage($request, 'image', 'spareparts')
            : null;
        $previousImagePath = $tenant->run(function () use ($partId, $validated, $imagePath): ?string {
            return DB::transaction(function () use ($partId, $validated, $imagePath): ?string {
                $part = DB::table('spare_parts')->where('id', $partId)->lockForUpdate()->first();
                abort_if($part === null, 404);
                DB::table('spare_parts')->where('id', $partId)->update([
                    'sku' => Str::upper(trim($validated['sku'])),
                    'name' => trim($validated['name']),
                    'purchase_price' => $validated['purchase_price'] ?? 0,
                    'price' => $validated['price'],
                    'category' => $validated['category'] ?? null,
                    'unit' => $validated['unit'],
                    'minimum_stock' => $validated['minimum_stock'],
                    'location' => $validated['location'] ?? null,
                    'image_path' => $imagePath ?? $part->image_path,
                    'updated_at' => now(),
                ]);

                return $imagePath === null ? null : $part->image_path;
            });
        });
        $this->deleteReplacedImage($previousImagePath, $imagePath);

        return redirect()->route('owner.stok')->with('success', 'Data sparepart berhasil diperbarui.');
    }

    public function adjustPartStock(Request $request, int $partId): RedirectResponse
    {
        $validated = $request->validate([
            'adjustment' => ['required', 'integer', 'between:-100000,100000', 'not_in:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $tenant = $this->currentTenant();

        $tenant->run(function () use ($validated, $partId, $request): void {
            DB::transaction(function () use ($validated, $partId, $request): void {
                $part = DB::table('spare_parts')->where('id', $partId)->lockForUpdate()->first();
                abort_if($part === null, 404);

                $stockBefore = (int) $part->stock;
                $stockAfter = $stockBefore + (int) $validated['adjustment'];
                if ($stockAfter < 0) {
                    throw ValidationException::withMessages([
                        'adjustment' => 'Penyesuaian stok tidak boleh membuat stok menjadi negatif.',
                    ]);
                }

                DB::table('spare_parts')->where('id', $partId)->update([
                    'stock' => $stockAfter,
                    'updated_at' => now(),
                ]);
                DB::table('inventory_movements')->insert([
                    'spare_part_id' => $partId,
                    'movement_type' => $validated['adjustment'] > 0 ? 'stock_in' : 'stock_out',
                    'quantity' => abs((int) $validated['adjustment']),
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'central_user_id' => $request->user()->id,
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        });

        return redirect()->route('owner.stok')->with('success', 'Stok sparepart berhasil diperbarui.');
    }

    public function updateWorkOrderStatus(
        Request $request,
        int $workOrderId,
        ServiceReminderService $serviceReminderService,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'completed'])],
        ]);
        $tenant = $this->currentTenant();

        $tenant->run(function () use ($validated, $workOrderId, $serviceReminderService): void {
            DB::transaction(function () use ($validated, $workOrderId, $serviceReminderService): void {
                $workOrder = DB::table('work_orders')
                    ->where('id', $workOrderId)
                    ->lockForUpdate()
                    ->first();
                abort_if($workOrder === null, 404);

                $validTransition = ($workOrder->status === 'waiting' && $validated['status'] === 'in_progress')
                    || ($workOrder->status === 'in_progress' && $validated['status'] === 'completed');
                if (! $validTransition) {
                    throw ValidationException::withMessages([
                        'status' => 'Status antrean tidak dapat diubah dari kondisi saat ini.',
                    ]);
                }

                $timestamps = ['updated_at' => now()];
                if ($validated['status'] === 'in_progress') {
                    $timestamps['started_at'] = now();
                } else {
                    $timestamps['completed_at'] = now();
                }

                DB::table('work_orders')->where('id', $workOrderId)->update([
                    'status' => $validated['status'],
                    ...$timestamps,
                ]);

                if ($validated['status'] === 'completed') {
                    $serviceReminderService->scheduleForWorkOrder($workOrderId);
                    app(WorkOrderInvoiceService::class)->createPendingInvoice($workOrderId);
                }
            });
        });

        return redirect()->route('owner.antrean')->with('success', 'Status antrean berhasil diperbarui.');
    }

    private function currentTenant(): Tenant
    {
        return Tenant::query()->findOrFail(auth()->user()->tenant_id);
    }

    private function storePublicImage(Request $request, string $field, string $directory): string
    {
        $path = $request->file($field)?->store($directory, 'public');
        if (! is_string($path)) {
            throw new \RuntimeException('Foto gagal disimpan ke penyimpanan publik.');
        }

        return $path;
    }

    private function deleteReplacedImage(?string $previousPath, ?string $currentPath): void
    {
        if ($previousPath !== null && $previousPath !== $currentPath) {
            Storage::disk('public')->delete($previousPath);
        }
    }
}
