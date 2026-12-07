<x-superadmin-layout
    title="Edit Data Bengkel - AMAHAY"
    headerTitle="Edit Biodata Bengkel"
>
    <div class="mx-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="mb-6 text-sm text-slate-500">Perbarui identitas bengkel dan akun Owner. Password dapat dikosongkan jika tidak ingin menggantinya.</p>

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('superadmin.tenant.update', $tenant) }}" method="POST" class="space-y-5">
            @csrf
            @method('PATCH')

            <label for="tenant_name" class="block space-y-1.5 text-sm font-medium text-slate-700">
                <span>Nama Bengkel</span>
                <input id="tenant_name" name="tenant_name" value="{{ old('tenant_name', $tenant->getAttribute('tenant_name')) }}" required maxlength="255"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
            </label>

            <label for="subdomain" class="block space-y-1.5 text-sm font-medium text-slate-700">
                <span>Subdomain Bengkel</span>
                <div class="flex overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    <input id="subdomain" name="subdomain" value="{{ old('subdomain', $subdomain) }}" required maxlength="63"
                        class="w-full min-w-0 bg-transparent px-4 py-3 text-sm text-slate-900 focus:outline-none">
                    <span class="flex items-center border-l border-slate-200 px-4 text-sm text-slate-500">.{{ $tenantBaseDomain }}</span>
                </div>
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <label for="owner_name" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>Nama Pemilik (Owner)</span>
                    <input id="owner_name" name="owner_name" value="{{ old('owner_name', $owner?->name ?? $tenant->getAttribute('owner_name')) }}" required maxlength="255"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                </label>
                <label for="owner_email" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>Email Owner</span>
                    <input id="owner_email" type="email" name="owner_email" value="{{ old('owner_email', $owner?->email ?? $tenant->getAttribute('owner_email')) }}" required maxlength="255"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                </label>
                <label for="phone" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>No. Telepon / WhatsApp</span>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $tenant->getAttribute('phone')) }}" required maxlength="15" inputmode="numeric"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                </label>
                <label for="owner_password" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>{{ $owner ? 'Password Owner (opsional)' : 'Password Owner baru' }}</span>
                    <input id="owner_password" type="password" name="owner_password" minlength="8" @required($owner === null) autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                </label>
            </div>

            <label for="owner_password_confirmation" class="block space-y-1.5 text-sm font-medium text-slate-700">
                <span>Konfirmasi Password Owner</span>
                <input id="owner_password_confirmation" type="password" name="owner_password_confirmation" minlength="8" @required($owner === null) autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
            </label>

            <label for="address" class="block space-y-1.5 text-sm font-medium text-slate-700">
                <span>Alamat Lengkap Bengkel</span>
                <textarea id="address" name="address" rows="3" maxlength="2000" required
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">{{ old('address', $tenant->getAttribute('address')) }}</textarea>
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <label for="city" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>Kota / Kabupaten</span>
                    <input id="city" name="city" value="{{ old('city', $tenant->getAttribute('city')) }}" required maxlength="120"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                </label>
                <label for="package" class="block space-y-1.5 text-sm font-medium text-slate-700">
                    <span>Paket Langganan</span>
                    <select id="package" name="package" required
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-amber-500 focus:outline-none">
                        @foreach ($packages as $key => $package)
                            <option value="{{ $key }}" @selected(old('package', $tenant->getAttribute('package')) === $key)>
                                {{ $package['name'] }} — {{ $package['price'] }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button type="submit" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">Simpan Perubahan</button>
                <a href="{{ route('superadmin.tenant') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
            </div>
        </form>
    </div>
</x-superadmin-layout>
