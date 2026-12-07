<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Platform\Services\TenantProfileSynchronizer;
use App\Modules\Platform\Services\TenantPackageCatalog;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Stancl\Tenancy\Database\Models\Domain;

class TenantRegistrationController extends Controller
{
    public function create(Request $request, TenantPackageCatalog $packageCatalog): View|RedirectResponse
    {
        if ($redirect = $this->existingAccountDestination($request)) {
            return $redirect;
        }

        return view('auth.register', [
            'packages' => $packageCatalog->all(),
            'tenantBaseDomain' => $this->tenantBaseDomain($request),
        ]);
    }

    public function store(
        Request $request,
        TenantPackageCatalog $packageCatalog,
        TenantProfileSynchronizer $profileSynchronizer,
    ): RedirectResponse
    {
        if ($redirect = $this->existingAccountDestination($request)) {
            return $redirect;
        }

        $user = $request->user();
        $isSuperAdmin = $user->role === 'Super Admin';
        abort_unless($isSuperAdmin || ($user->role === 'Pelanggan' && $user->tenant_id === null), 403);
        $baseDomain = $this->tenantBaseDomain($request);
        $request->merge([
            'owner_email' => Str::lower(trim((string) $request->input('owner_email'))),
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')),
        ]);
        $ownerEmailRule = Rule::unique('users', 'email');
        $ownerPhoneRule = Rule::unique('users', 'phone');
        if (! $isSuperAdmin) {
            $ownerEmailRule->ignore($user->getKey());
            $ownerPhoneRule->ignore($user->getKey());
        }

        $validated = $request->validate([
            'tenant_name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required',
                'string',
                'max:63',
                'regex:/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\z/i',
                function (string $attribute, mixed $value, Closure $fail) use ($baseDomain): void {
                    $domain = Str::lower((string) $value).'.'.$baseDomain;

                    if (Domain::where('domain', $domain)->exists()) {
                        $fail('Domain tersebut sudah digunakan.');
                    }
                },
            ],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', $ownerEmailRule],
            'owner_password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'digits_between:9,15', $ownerPhoneRule],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:120'],
            'package' => ['required', Rule::in(array_keys($packageCatalog->all()))],
        ], [
            'subdomain.regex' => 'Subdomain hanya boleh berisi huruf, angka, dan tanda hubung.',
            'phone.digits_between' => 'Nomor telepon/WhatsApp harus terdiri dari 9 sampai 15 digit.',
            'owner_email.unique' => 'Email Owner sudah digunakan akun lain.',
            'phone.unique' => 'Nomor telepon/WhatsApp sudah digunakan akun lain.',
        ]);

        if (! $isSuperAdmin && ! Hash::check($validated['owner_password'], $user->password)) {
            return back()
                ->withErrors(['owner_password' => 'Password harus sesuai dengan akun yang sedang login.'])
                ->withInput($request->except('owner_password', 'owner_password_confirmation'));
        }

        $package = $packageCatalog->all()[$validated['package']];
        $tenant = Tenant::create([
            'tenant_name' => $validated['tenant_name'],
            'owner_name' => $validated['owner_name'],
            'owner_email' => $validated['owner_email'],
            'phone' => $validated['phone'],
            'address' => trim($validated['address']),
            'city' => trim($validated['city']),
            'package' => $validated['package'],
            'status' => $isSuperAdmin ? 'active' : 'pending',
        ]);
        $invoiceNumber = $isSuperAdmin ? null : 'SUB-'.Str::upper((string) Str::ulid());

        $owner = DB::transaction(function () use (
            $validated,
            $tenant,
            $user,
            $baseDomain,
            $package,
            $invoiceNumber,
            $isSuperAdmin,
        ): User {
            $tenant->createDomain(Str::lower($validated['subdomain']).'.'.$baseDomain);

            if (! $isSuperAdmin) {
                DB::table('subscription_invoices')->insert([
                    'tenant_id' => $tenant->getTenantKey(),
                    'invoice_number' => $invoiceNumber,
                    'package' => $validated['package'],
                    'package_name' => $package['name'],
                    'amount' => $package['amount'],
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $user->update([
                    'name' => $validated['owner_name'],
                    'email' => $validated['owner_email'],
                    'phone' => $validated['phone'],
                    'role' => 'Owner',
                    'tenant_id' => $tenant->getTenantKey(),
                ]);

                return $user->fresh();
            }

            return User::create([
                'username' => $this->uniqueOwnerUsername($validated['owner_email']),
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
                'phone' => $validated['phone'],
                'role' => 'Owner',
                'tenant_id' => $tenant->getTenantKey(),
            ]);
        });

        $profileSynchronizer->sync($tenant, $owner);

        if ($isSuperAdmin) {
            return redirect()->route('superadmin.tenant')
                ->with('success', 'Tenant '.$validated['tenant_name'].' berhasil dibuat.');
        }

        $request->session()->regenerate();

        return redirect()->route('tenant.payment.show', ['tenant' => $tenant->getTenantKey()]);
    }

    private function uniqueOwnerUsername(string $email): string
    {
        $localPart = Str::before($email, '@');
        $base = trim(substr((string) preg_replace('/[^a-z0-9_]+/', '_', Str::lower($localPart)), 0, 24), '_');
        $base = strlen($base) >= 3 ? $base : 'owner';
        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $ending = '_'.$suffix++;
            $username = substr($base, 0, 30 - strlen($ending)).$ending;
        }

        return $username;
    }

    private function existingAccountDestination(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        return match ($user->role) {
            'Owner' => $this->ownerDestination($user),
            'Kasir' => redirect()->route('owner.kasir'),
            'Mekanik' => redirect()->route('owner.mekanik'),
            'Pelanggan' => $user->tenant_id === null
                ? null
                : $this->customerDestination($user),
            'Super Admin' => null,
            default => $user->tenant_id === null ? null : abort(403),
        };
    }

    private function customerDestination(User $user): RedirectResponse
    {
        $hasPendingInvoice = DB::table('subscription_invoices')
            ->where('tenant_id', $user->tenant_id)
            ->where('status', 'pending')
            ->exists();

        return $hasPendingInvoice
            ? redirect()->route('tenant.payment.show', ['tenant' => $user->tenant_id])
            : redirect()->route('user.menu');
    }

    private function ownerDestination(User $user): RedirectResponse
    {
        $invoice = $user->tenant_id === null
            ? null
            : DB::table('subscription_invoices')
                ->where('tenant_id', $user->tenant_id)
                ->where('status', 'pending')
                ->orderByDesc('id')
                ->value('invoice_number');

        return is_string($invoice)
            ? redirect()->route('tenant.checkout.show', ['invoice' => $invoice])
            : redirect()->route('owner.home');
    }

    private function tenantBaseDomain(Request $request): string
    {
        $baseDomain = trim((string) config('tenancy.base_domain'));

        return Str::lower($baseDomain !== '' ? $baseDomain : $request->getHost());
    }
}
