<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Modules\Platform\Services\TenantPackageCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionBillingController extends Controller
{
    public function registrationPayment(Request $request, string $tenantId): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless((string) $user->tenant_id === $tenantId, 404);

        $tenant = Tenant::query()->with('domains')->findOrFail($tenantId);
        if ($tenant->isActive()) {
            return $user->role === 'Owner'
                ? redirect()->route('owner.home')
                : redirect()->route('user.menu');
        }
        abort_unless(in_array($tenant->getAttribute('status'), ['pending', 'pending_payment'], true), 404);

        $invoice = DB::table('subscription_invoices')
            ->where('tenant_id', $tenant->getTenantKey())
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();
        abort_if($invoice === null, 404);

        return view('tenant.payment-paket', [
            'tenant' => $tenant,
            'invoice' => $invoice,
            'domain' => $tenant->domains->first()?->getAttribute('domain'),
            'sandboxEnabled' => (bool) config('services.qris.sandbox_enabled'),
        ]);
    }

    public function simulateRegistrationPayment(Request $request, string $tenantId): RedirectResponse
    {
        abort_unless(config('services.qris.sandbox_enabled'), 404);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['qris', 'va_bca', 'va_bri', 'va_mandiri'])],
        ]);
        $user = $request->user();
        abort_unless((string) $user->tenant_id === $tenantId, 404);

        DB::transaction(function () use ($tenantId, $user, $validated): void {
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenantId);
            $invoice = DB::table('subscription_invoices')
                ->where('tenant_id', $tenant->getTenantKey())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
            abort_if($invoice === null, 404);

            if ($invoice->status === 'paid') {
                abort_unless($tenant->isActive(), 404);
                $user->update([
                    'role' => 'Owner',
                    'tenant_id' => $tenant->getTenantKey(),
                ]);

                return;
            }

            abort_unless(
                $invoice->status === 'pending'
                    && in_array($tenant->getAttribute('status'), ['pending', 'pending_payment'], true),
                404,
            );

            $periodStartsAt = CarbonImmutable::now();
            $periodEndsAt = $periodStartsAt->addMonthNoOverflow();

            DB::table('subscription_invoices')
                ->where('id', $invoice->id)
                ->update([
                    'payment_method' => $validated['payment_method'],
                    'status' => 'paid',
                    'paid_at' => $periodStartsAt,
                    'subscription_starts_at' => $periodStartsAt,
                    'subscription_ends_at' => $periodEndsAt,
                    'updated_at' => $periodStartsAt,
                ]);

            $tenant->update([
                'status' => 'active',
                'subscription_started_at' => $periodStartsAt,
                'subscription_ends_at' => $periodEndsAt,
            ]);
            $user->update([
                'role' => 'Owner',
                'tenant_id' => $tenant->getTenantKey(),
            ]);
        });

        return redirect()->route('owner.home')->with('success', 'Konfirmasi pembayaran berhasil dicatat. Bengkel Anda telah aktif.');
    }

    public function checkout(Request $request, string $invoice): View|RedirectResponse
    {
        $tenant = Tenant::query()->findOrFail($request->user()->tenant_id);
        $subscriptionInvoice = DB::table('subscription_invoices')
            ->where('tenant_id', $tenant->getTenantKey())
            ->where('invoice_number', $invoice)
            ->first();

        abort_if($subscriptionInvoice === null, 404);

        if ($subscriptionInvoice->status === 'paid') {
            return redirect()->route('owner.home');
        }

        return view('tenant.checkout-langganan', [
            'tenant' => $tenant,
            'invoice' => $subscriptionInvoice,
            'sandboxEnabled' => (bool) config('services.qris.sandbox_enabled'),
        ]);
    }

    public function simulate(Request $request, string $invoice): RedirectResponse
    {
        abort_unless(config('services.qris.sandbox_enabled'), 404);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['qris', 'virtual_account'])],
        ]);
        $tenantId = $request->user()->tenant_id;

        DB::transaction(function () use ($invoice, $tenantId, $validated): void {
            $subscriptionInvoice = DB::table('subscription_invoices')
                ->where('tenant_id', $tenantId)
                ->where('invoice_number', $invoice)
                ->lockForUpdate()
                ->first();

            abort_if($subscriptionInvoice === null, 404);

            if ($subscriptionInvoice->status === 'paid') {
                return;
            }

            $periodStartsAt = CarbonImmutable::now();
            $periodEndsAt = $periodStartsAt->addMonthNoOverflow();

            DB::table('subscription_invoices')
                ->where('id', $subscriptionInvoice->id)
                ->update([
                    'payment_method' => $validated['payment_method'],
                    'status' => 'paid',
                    'paid_at' => $periodStartsAt,
                    'subscription_starts_at' => $periodStartsAt,
                    'subscription_ends_at' => $periodEndsAt,
                    'updated_at' => $periodStartsAt,
                ]);

            $tenant = Tenant::query()->findOrFail($tenantId);
            $tenant->update([
                'status' => 'active',
                'subscription_started_at' => $periodStartsAt,
                'subscription_ends_at' => $periodEndsAt,
            ]);
        });

        return redirect()->route('owner.home')->with('success', 'Konfirmasi pembayaran langganan berhasil dicatat.');
    }

    public function index(Request $request, TenantPackageCatalog $packageCatalog): View
    {
        $tenant = Tenant::query()->findOrFail($request->user()->tenant_id);
        $invoices = DB::table('subscription_invoices')
            ->where('tenant_id', $tenant->getTenantKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $package = $packageCatalog->all(false)[$tenant->getAttribute('package')] ?? null;

        return view('tenant.langganan', [
            'tenant' => $tenant,
            'invoices' => $invoices,
            'activePackageName' => $package['name'] ?? (string) $tenant->getAttribute('package'),
            'subscriptionStartsAt' => $tenant->getAttribute('subscription_started_at'),
            'subscriptionEndsAt' => $tenant->getAttribute('subscription_ends_at'),
        ]);
    }
}
