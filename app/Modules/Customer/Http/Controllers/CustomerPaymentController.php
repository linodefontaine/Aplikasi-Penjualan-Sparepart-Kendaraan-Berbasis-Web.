<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Modules\Workshop\Payments\DemoPaymentMethods;
use App\Modules\Workshop\Payments\Exceptions\GatewayUnavailableException;
use App\Modules\Workshop\Payments\PaymentService;
use App\Modules\Workshop\Payments\QrisSvgRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerPaymentController extends Controller
{
    private const CUSTOMER_PAYMENT_METHODS = [
        'qris' => 'QRIS',
        'va_bca' => 'Virtual Account BCA',
        'va_bri' => 'Virtual Account BRI',
        'va_bni' => 'Virtual Account BNI',
        'va_mandiri' => 'Virtual Account Mandiri',
        'cash' => 'Bayar di Tempat / Ambil di Toko',
    ];

    public function show(Request $request, string $id, string $invoice, QrisSvgRenderer $renderer): View
    {
        $tenant = $this->activeTenant($id);
        $order = $tenant->run(function () use ($request, $invoice): ?array {
            $sale = $this->ownedSaleQuery($request, $invoice)
                ->first([
                    'sales.*',
                    DB::raw('COALESCE(sale_customers.name, work_order_customers.name) as customer_name'),
                ]);
            if ($sale === null) {
                return null;
            }

            $payment = DB::table('payments')
                ->where('sale_id', $sale->id)
                ->latest('id')
                ->first();
            if ($payment === null) {
                return null;
            }

            $attempt = DB::table('payment_attempts')
                ->where('payment_id', $payment->id)
                ->orderByDesc('attempt_number')
                ->first();
            $expiresAt = $attempt?->expires_at !== null
                ? CarbonImmutable::parse($attempt->expires_at)
                : null;
            $expired = $attempt !== null
                && ($attempt->status === 'expired'
                    || ($attempt->status === 'pending' && ($expiresAt === null || ! $expiresAt->isFuture())));
            $active = $attempt !== null
                && $attempt->status === 'pending'
                && $attempt->qris_payload !== null
                && ! $expired;

            return [
                'sale' => $sale,
                'payment' => $payment,
                'items' => DB::table('sale_items')->where('sale_id', $sale->id)->get(),
                'attempt' => $attempt,
                'expiresAtIso' => $expiresAt?->toIso8601String(),
                'expired' => $expired,
                'active' => $active,
            ];
        });
        abort_if($order === null, 404);

        $selectedMethod = $order['payment']->payment_method === 'bank_transfer'
            ? 'va_bca'
            : $order['payment']->payment_method;
        $paymentMethods = $order['sale']->work_order_id !== null
            ? [
                'qris' => self::CUSTOMER_PAYMENT_METHODS['qris'],
                'va_bca' => self::CUSTOMER_PAYMENT_METHODS['va_bca'],
                'cash' => 'Bayar di Toko (Tunai)',
            ]
            : self::CUSTOMER_PAYMENT_METHODS;
        if (! \array_key_exists($selectedMethod, $paymentMethods)) {
            $selectedMethod = 'qris';
        }
        $methodReady = $order['payment']->payment_method === $selectedMethod;
        $paymentDetails = $order['payment']->notes
            ? json_decode($order['payment']->notes, true)
            : [];
        $bankCode = str_starts_with($selectedMethod, 'va_') ? $selectedMethod : null;

        return view('bengkel.pembayaran', [
            'tenant' => $tenant,
            'order' => $order,
            'selectedMethod' => $selectedMethod,
            'methodReady' => $methodReady,
            'paymentDetails' => is_array($paymentDetails) ? $paymentDetails : [],
            'paymentMethods' => $paymentMethods,
            'virtualAccountNumber' => $bankCode
                ? DemoPaymentMethods::virtualAccountNumber((string) $tenant->getTenantKey(), $invoice, $bankCode)
                : null,
            'sandboxEnabled' => (bool) config('services.qris.sandbox_enabled'),
            'qrisSvg' => $order['active'] && config('services.qris.sandbox_enabled')
                ? $renderer->svg((string) $order['attempt']->qris_payload)
                : null,
        ]);
    }

    public function selectMethod(Request $request, string $id, string $invoice, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(self::CUSTOMER_PAYMENT_METHODS))],
        ]);
        $method = $validated['payment_method'];
        if ($method === 'qris' && ! config('services.qris.sandbox_enabled')) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran QRIS belum dikonfigurasi untuk lingkungan ini.',
            ]);
        }

        $tenant = $this->activeTenant($id);
        $paymentId = $tenant->run(function () use ($request, $invoice, $method): int {
            return DB::transaction(function () use ($request, $invoice, $method): int {
                $payment = $this->ownedPayment($request, $invoice, lockForUpdate: true);
                if ($payment->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'payment' => 'Metode pembayaran tidak dapat diubah setelah transaksi selesai.',
                    ]);
                }
                $workOrderId = DB::table('sales')->where('id', $payment->sale_id)->value('work_order_id');
                $this->assertMethodAllowedForWorkOrder($method, $workOrderId);

                DB::table('payments')->where('id', $payment->id)->update([
                    'payment_method' => $method,
                    'updated_at' => now(),
                ]);

                return (int) $payment->id;
            }, attempts: 3);
        });

        if ($method === 'qris') {
            try {
                $tenant->run(fn () => $paymentService->createQrisAttempt($paymentId));
            } catch (GatewayUnavailableException $exception) {
                report($exception);

                return $this->paymentRedirect($tenant, $invoice)
                    ->with('error', 'QRIS sandbox sedang mengalami gangguan. Coba buat tagihan kembali.');
            }
        }

        return $this->paymentRedirect($tenant, $invoice)
            ->with('success', 'Metode pembayaran berhasil dipilih.');
    }

    public function simulate(Request $request, string $id, string $invoice, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(self::CUSTOMER_PAYMENT_METHODS))],
        ]);
        $method = $validated['payment_method'];
        $tenant = $this->activeTenant($id);

        $paymentCompleted = $tenant->run(function () use ($request, $invoice, $method, $paymentService): bool {
            if ($method === 'cash') {
                return DB::transaction(function () use ($request, $invoice, $method): bool {
                    $payment = $this->ownedPayment($request, $invoice, lockForUpdate: true);
                    $sale = DB::table('sales')
                        ->where('id', $payment->sale_id)
                        ->lockForUpdate()
                        ->first(['id', 'work_order_id', 'status', 'total']);
                    abort_if($sale === null, 404);
                    $this->assertMethodAllowedForWorkOrder($method, $sale->work_order_id);

                    if ($payment->status !== 'pending' || $sale->status !== 'pending') {
                        throw ValidationException::withMessages([
                            'payment' => 'Transaksi tidak lagi menunggu pembayaran.',
                        ]);
                    }

                    if ($payment->payment_method !== $method
                        || round((float) $sale->total, 2) !== round((float) $payment->amount, 2)) {
                        throw ValidationException::withMessages([
                            'payment' => 'Periksa metode dan nominal pembayaran sebelum melanjutkan.',
                        ]);
                    }

                    DB::table('payments')->where('id', $payment->id)->update([
                        'status' => 'pending',
                        'paid_at' => null,
                        'updated_at' => now(),
                    ]);

                    return false;
                }, attempts: 3);
            }

            $payment = $this->ownedPayment($request, $invoice);
            $workOrderId = DB::table('sales')->where('id', $payment->sale_id)->value('work_order_id');
            $this->assertMethodAllowedForWorkOrder($method, $workOrderId);
            if ($payment->payment_method !== $method) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Pilih metode pembayaran yang sedang ditampilkan.',
                ]);
            }

            if ($method === 'qris') {
                $paymentService->simulateSandboxPayment((int) $payment->id, (int) $request->user()->id);
            } else {
                $paymentService->simulateDemoPayment(
                    (int) $payment->id,
                    $method,
                    (int) $request->user()->id,
                    (int) $request->user()->id,
                );
            }

            return DB::table('payments')->where('id', $payment->id)->value('status') === 'completed';
        });

        if ($paymentCompleted) {
            $tenantKey = (string) $tenant->getTenantKey();
            $checkoutsKey = 'cart.checkouts.'.$tenantKey;
            $checkouts = $request->session()->get($checkoutsKey, []);
            if (is_array($checkouts) && isset($checkouts[$invoice])) {
                $cart = $request->session()->get('cart.tenant.'.$tenantKey, []);
                $selectedIds = $request->session()->get('cart.selected.'.$tenantKey, []);
                $cartFingerprint = hash('sha256', serialize([
                    is_array($cart) ? $cart : [],
                    is_array($selectedIds) ? $selectedIds : [],
                ]));

                if (hash_equals((string) $checkouts[$invoice], $cartFingerprint)) {
                    $request->session()->forget([
                        'cart.tenant.'.$tenantKey,
                        'cart.selected.'.$tenantKey,
                    ]);
                }

                unset($checkouts[$invoice]);
                if ($checkouts === []) {
                    $request->session()->forget($checkoutsKey);
                } else {
                    $request->session()->put($checkoutsKey, $checkouts);
                }
            }
        }

        return $this->paymentRedirect($tenant, $invoice)
            ->with('success', $paymentCompleted
                ? 'Pembayaran demo berhasil. Bukti lunas tersedia di bawah.'
                : 'Pesanan dicatat untuk pembayaran tunai di toko. Status tetap menunggu sampai kasir menerima pembayaran.');
    }

    private function ownedPayment(Request $request, string $invoice, bool $lockForUpdate = false): object
    {
        $saleQuery = $this->ownedSaleQuery($request, $invoice)->select('sales.id');
        if ($lockForUpdate) {
            $saleQuery->lockForUpdate();
        }
        $sale = $saleQuery->first();
        abort_if($sale === null, 404);

        $paymentQuery = DB::table('payments')
            ->where('sale_id', $sale->id)
            ->latest('id');
        if ($lockForUpdate) {
            $paymentQuery->lockForUpdate();
        }
        $payment = $paymentQuery->first();
        abort_if($payment === null, 404);

        return $payment;
    }

    private function ownedSaleQuery(Request $request, string $invoice): Builder
    {
        $email = $this->customerEmail($request->user()->email);
        $phoneCandidates = $email === null ? $this->phoneCandidates($request->user()->phone) : [];

        return DB::table('sales')
            ->leftJoin('customers as sale_customers', 'sale_customers.id', '=', 'sales.customer_id')
            ->leftJoin('work_orders', 'work_orders.id', '=', 'sales.work_order_id')
            ->leftJoin('customers as work_order_customers', 'work_order_customers.id', '=', 'work_orders.customer_id')
            ->where('sales.invoice_number', $invoice)
            ->where(function (Builder $query) use ($request, $email, $phoneCandidates): void {
                foreach (['sale_customers', 'work_order_customers'] as $alias) {
                    $query->orWhere(function (Builder $customerQuery) use ($request, $email, $phoneCandidates, $alias): void {
                        $customerQuery->where("{$alias}.central_user_id", $request->user()->id)
                            ->orWhere(function (Builder $contactQuery) use ($email, $phoneCandidates, $alias): void {
                                $contactQuery->whereNull("{$alias}.central_user_id");
                                if ($email !== null) {
                                    $contactQuery->whereRaw("LOWER({$alias}.email) = ?", [$email]);
                                } elseif ($phoneCandidates !== []) {
                                    $phoneDigits = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$alias}.phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '')";
                                    $placeholders = implode(', ', array_fill(0, \count($phoneCandidates), '?'));
                                    $contactQuery->whereRaw("{$phoneDigits} IN ({$placeholders})", $phoneCandidates);
                                } else {
                                    $contactQuery->whereRaw('1 = 0');
                                }
                            });
                    });
                }
            });
    }

    private function customerEmail(?string $email): ?string
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)
            || str_ends_with(mb_strtolower((string) $email), '@accounts.amahay.invalid')) {
            return null;
        }

        return mb_strtolower($email);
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

    private function assertMethodAllowedForWorkOrder(string $method, ?int $workOrderId): void
    {
        if ($workOrderId !== null && ! \in_array($method, ['qris', 'va_bca', 'cash'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pilih QRIS, Virtual Account BCA, atau tunai di toko untuk pembayaran work order.',
            ]);
        }
    }

    private function activeTenant(string $id): Tenant
    {
        $tenant = Tenant::query()->with('domains')->findOrFail($id);
        abort_unless($tenant->isActive(), 404);

        return $tenant;
    }

    private function paymentRedirect(Tenant $tenant, string $invoice): RedirectResponse
    {
        return redirect()->route('user.bengkel.pembayaran', [
            'id' => $tenant->getTenantKey(),
            'invoice' => $invoice,
        ]);
    }
}
