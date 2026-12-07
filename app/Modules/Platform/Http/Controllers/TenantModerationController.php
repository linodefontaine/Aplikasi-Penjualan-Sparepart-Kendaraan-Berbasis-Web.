<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Platform\Services\TenantPackageCatalog;
use App\Modules\Platform\Services\TenantProfileSynchronizer;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Stancl\Tenancy\Database\Models\Domain;

class TenantModerationController extends Controller
{
    public function edit(Tenant $tenant, TenantPackageCatalog $packageCatalog): View
    {
        $tenant->load(['domains', 'owner']);
        $baseDomain = (string) config('tenancy.base_domain', 'yumayume.id');
        $domain = (string) ($tenant->domains->first()?->getAttribute('domain') ?? '');
        $subdomain = str_ends_with($domain, '.'.$baseDomain)
            ? substr($domain, 0, -strlen('.'.$baseDomain))
            : Str::before($domain, '.');

        return view('superadmin.tenant-form', [
            'tenant' => $tenant,
            'owner' => $tenant->owner,
            'packages' => $packageCatalog->all(),
            'tenantBaseDomain' => $baseDomain,
            'subdomain' => $subdomain,
        ]);
    }

    public function update(
        Request $request,
        Tenant $tenant,
        TenantPackageCatalog $packageCatalog,
        TenantProfileSynchronizer $profileSynchronizer,
    ): RedirectResponse {
        $owner = $tenant->owner;
        $request->merge([
            'owner_email' => Str::lower(trim((string) $request->input('owner_email'))),
            'phone' => preg_replace('/\D+/', '', (string) $request->input('phone')),
        ]);
        $ownerEmailRule = Rule::unique('users', 'email');
        $ownerPhoneRule = Rule::unique('users', 'phone');
        if ($owner !== null) {
            $ownerEmailRule->ignore($owner->getKey());
            $ownerPhoneRule->ignore($owner->getKey());
        }
        $baseDomain = (string) config('tenancy.base_domain', 'yumayume.id');

        $validated = $request->validate([
            'tenant_name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required',
                'string',
                'max:63',
                'regex:/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\z/i',
                function (string $attribute, mixed $value, \Closure $fail) use ($baseDomain, $tenant): void {
                    $domain = Str::lower((string) $value).'.'.$baseDomain;

                    if (Domain::query()
                        ->where('domain', $domain)
                        ->where('tenant_id', '!=', $tenant->getTenantKey())
                        ->exists()) {
                        $fail('Domain tersebut sudah digunakan.');
                    }
                },
            ],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', $ownerEmailRule],
            'owner_password' => ['nullable', 'string', 'min:8', 'confirmed'],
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

        if ($owner === null && blank($validated['owner_password'] ?? null)) {
            throw ValidationException::withMessages([
                'owner_password' => 'Password wajib diisi untuk membuat akun Owner baru.',
            ]);
        }

        $owner = DB::transaction(function () use ($tenant, $owner, $validated, $baseDomain): User {
            $tenant->setAttribute('tenant_name', trim($validated['tenant_name']));
            $tenant->setAttribute('owner_name', trim($validated['owner_name']));
            $tenant->setAttribute('owner_email', $validated['owner_email']);
            $tenant->setAttribute('phone', $validated['phone']);
            $tenant->setAttribute('address', trim($validated['address']));
            $tenant->setAttribute('city', trim($validated['city']));
            $tenant->setAttribute('package', $validated['package']);
            $tenant->save();

            $domainName = Str::lower($validated['subdomain']).'.'.$baseDomain;
            $domain = $tenant->domains()->first();
            if ($domain === null) {
                $tenant->createDomain($domainName);
            } else {
                $domain->setAttribute('domain', $domainName);
                $domain->save();
            }

            if ($owner === null) {
                return User::create([
                    'username' => $this->uniqueOwnerUsername($validated['owner_email']),
                    'name' => trim($validated['owner_name']),
                    'email' => $validated['owner_email'],
                    'password' => $validated['owner_password'],
                    'phone' => $validated['phone'],
                    'role' => 'Owner',
                    'tenant_id' => $tenant->getTenantKey(),
                ]);
            }

            $ownerAttributes = [
                'name' => trim($validated['owner_name']),
                'email' => $validated['owner_email'],
                'phone' => $validated['phone'],
                'role' => 'Owner',
                'tenant_id' => $tenant->getTenantKey(),
            ];
            if (filled($validated['owner_password'] ?? null)) {
                $ownerAttributes['password'] = Hash::make($validated['owner_password']);
            }
            $owner->update($ownerAttributes);

            return $owner->fresh();
        });

        $profileSynchronizer->sync($tenant, $owner);

        return redirect()->route('superadmin.tenant')->with('success', 'Biodata bengkel berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'banned'])],
            'status_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $tenant->setAttribute('status', $validated['status']);
        $tenant->setAttribute('status_reason', $validated['status_reason'] ?? null);
        $tenant->save();

        return redirect()->route('superadmin.tenant')->with('success', 'Status tenant berhasil diperbarui.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->validate([
            'confirmation' => [
                'required',
                'string',
                Rule::in([(string) $tenant->getAttribute('tenant_name')]),
            ],
        ], [
            'confirmation.in' => 'Ketik nama bengkel dengan tepat untuk menghapus tenant.',
        ]);

        DB::transaction(function () use ($tenant): void {
            $tenantId = $tenant->getTenantKey();

            User::query()
                ->where('tenant_id', $tenantId)
                ->update([
                    'role' => 'Pelanggan',
                    'tenant_id' => null,
                ]);

            $tenant->domains()->delete();
            DB::table('subscription_invoices')->where('tenant_id', $tenantId)->delete();
        });

        try {
            $tenant->delete();
        } catch (QueryException $exception) {
            $database = $tenant->database();
            $sql = strtoupper(ltrim($exception->getSql()));

            if (! str_starts_with($sql, 'DROP DATABASE ')
                || $database->manager()->databaseExists($database->getName())) {
                throw $exception;
            }
        }

        return redirect()->route('superadmin.tenant')->with('success', 'Tenant dan database operasionalnya berhasil dihapus.');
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
}
