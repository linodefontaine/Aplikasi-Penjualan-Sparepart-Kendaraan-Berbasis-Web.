<x-superadmin-layout
    title="Manajemen Tenant - AMAHAY Admin"
    headerTitle="Manajemen Tenant"
>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Daftar Bengkel Langganan</h2>
            <p class="text-xs text-slate-500 mt-0.5">Kelola daftar tenant yang terdaftar pada platform.</p>
        </div>
        <a href="{{ route('tenant.create') }}"
            class="inline-flex w-fit items-center bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow-sm transition">
            + Daftarkan Bengkel Baru
        </a>
    </div>

    <div class="hidden md:block bg-white border border-slate-200 rounded-2xl overflow-x-auto shadow-sm">
        <table class="w-full min-w-[760px] text-left text-xs text-slate-600">
            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="px-6 py-3.5">Identitas Bengkel</th>
                    <th class="px-6 py-3.5">Kontak Pemilik</th>
                    <th class="px-6 py-3.5">Paket Langganan</th>
                    <th class="px-6 py-3.5">Status & Domain</th>
                    <th class="px-6 py-3.5">Tindakan Moderator</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($tenants as $tenant)
                    @php
                        $status = $tenant->getAttribute('status') ?? 'active';
                        [$statusLabel, $statusClass] = match ($status) {
                            'pending', 'pending_payment' => ['MENUNGGU PEMBAYARAN', 'border-amber-200 bg-amber-50 text-amber-700'],
                            'inactive' => ['NONAKTIF', 'border-amber-200 bg-amber-50 text-amber-700'],
                            'banned' => ['DIBLOKIR', 'border-red-200 bg-red-50 text-red-700'],
                            default => ['AKTIF', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
                        };
                    @endphp
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</p>
                            <p class="text-[10px] text-slate-500">
                                Bergabung: {{ $tenant->created_at?->format('d M Y') ?? '—' }}
                            </p>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $tenant->getAttribute('address') }}{{ $tenant->getAttribute('city') ? ', '.$tenant->getAttribute('city') : '' }}
                            </p>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-slate-900">{{ $tenant->owner?->name ?? $tenant->getAttribute('owner_name') ?? 'Pemilik belum tersedia' }}</p>
                            <p class="text-[10px] text-slate-500">{{ $tenant->owner?->email ?? $tenant->getAttribute('owner_email') }}</p>
                            <p class="text-[10px] text-slate-500">{{ $tenant->owner?->phone ?? $tenant->getAttribute('phone') ?? 'Kontak belum tersedia' }}</p>
                        </td>
                        <td class="px-6 py-4 font-medium text-slate-900">
                            {{ ucfirst((string) $tenant->getAttribute('package')) }}
                        </td>
                        <td class="px-6 py-4">
                            <span class="rounded-full border px-3 py-1 text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                            <p class="mt-2 text-[10px] text-slate-500">{{ $tenant->domains->first()?->domain ?? 'Domain belum tersedia' }}</p>
                        </td>
                        <td class="px-6 py-4">
                            <details class="min-w-52">
                                <summary class="cursor-pointer text-xs font-medium text-emerald-700 hover:text-emerald-800">Kelola tenant</summary>
                                <div class="mt-3 space-y-3">
                                    <a href="{{ route('superadmin.tenant.edit', $tenant) }}" class="block rounded-lg border border-slate-200 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit Biodata Bengkel</a>
                                    <form action="{{ route('superadmin.tenant.status', $tenant) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="sr-only" for="tenant-status-{{ $tenant->getTenantKey() }}">Status tenant</label>
                                        <select id="tenant-status-{{ $tenant->getTenantKey() }}" name="status" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2 py-2 text-[11px] text-slate-900 focus:border-emerald-500 focus:outline-none">
                                            @if (in_array($status, ['pending', 'pending_payment'], true))
                                                <option value="" selected disabled>Menunggu pembayaran</option>
                                            @endif
                                            <option value="active" @selected($status === 'active')>Aktifkan</option>
                                            <option value="inactive" @selected($status === 'inactive')>Nonaktifkan</option>
                                            <option value="banned" @selected($status === 'banned')>Blokir</option>
                                        </select>
                                        <input type="text" name="status_reason" maxlength="500" placeholder="Alasan (opsional)" value="{{ $tenant->getAttribute('status_reason') }}" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-[11px] text-slate-900 placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-[11px] font-medium text-white hover:bg-emerald-700 transition">Simpan status</button>
                                    </form>
                                    <form action="{{ route('superadmin.tenant.destroy', $tenant) }}" method="POST" class="space-y-2 border-t border-slate-200 pt-3">
                                        @csrf
                                        @method('DELETE')
                                        <label class="block text-[10px] text-red-700">Hapus permanen — ketik nama bengkel</label>
                                        <input type="text" name="confirmation" required autocomplete="off" class="w-full rounded-lg border border-red-300 bg-white px-2 py-2 text-[11px] text-slate-900 focus:border-red-500 focus:outline-none">
                                        <button type="submit" class="w-full rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-medium text-red-700 hover:bg-red-100 transition">Hapus tenant & database</button>
                                    </form>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                            Belum ada tenant yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="space-y-4 md:hidden">
        @forelse ($tenants as $tenant)
            @php
                $status = $tenant->getAttribute('status') ?? 'active';
                [$statusLabel, $statusClass] = match ($status) {
                    'pending', 'pending_payment' => ['MENUNGGU PEMBAYARAN', 'border-amber-200 bg-amber-50 text-amber-700'],
                    'inactive' => ['NONAKTIF', 'border-amber-200 bg-amber-50 text-amber-700'],
                    'banned' => ['DIBLOKIR', 'border-red-200 bg-red-50 text-red-700'],
                    default => ['AKTIF', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
                };
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="break-words text-sm font-bold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</h3>
                        <p class="mt-1 text-[10px] text-slate-500">
                            Bergabung: {{ $tenant->created_at?->format('d M Y') ?? '—' }}
                        </p>
                        <p class="mt-1 break-words text-[10px] text-slate-500">
                            {{ $tenant->getAttribute('address') }}{{ $tenant->getAttribute('city') ? ', '.$tenant->getAttribute('city') : '' }}
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-1 gap-3 text-xs">
                    <div>
                        <dt class="text-slate-500">Pemilik</dt>
                        <dd class="mt-1 text-slate-900">{{ $tenant->owner?->name ?? $tenant->getAttribute('owner_name') ?? 'Belum tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Email Owner</dt>
                        <dd class="mt-1 break-all text-slate-900">{{ $tenant->owner?->email ?? $tenant->getAttribute('owner_email') ?? 'Belum tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Telepon / WhatsApp</dt>
                        <dd class="mt-1 break-all text-slate-900">{{ $tenant->owner?->phone ?? $tenant->getAttribute('phone') ?? 'Belum tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Paket</dt>
                        <dd class="mt-1 text-slate-900">{{ ucfirst((string) $tenant->getAttribute('package')) }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Domain</dt>
                        <dd class="mt-1 break-all text-slate-900">{{ $tenant->domains->first()?->domain ?? 'Belum tersedia' }}</dd>
                    </div>
                </dl>
                <details class="mt-5 border-t border-slate-200 pt-4">
                    <summary class="cursor-pointer text-xs font-medium text-emerald-700">Tindakan moderator</summary>
                    <div class="mt-3 space-y-3">
                        <a href="{{ route('superadmin.tenant.edit', $tenant) }}" class="block rounded-lg border border-slate-200 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit Biodata Bengkel</a>
                        <form action="{{ route('superadmin.tenant.status', $tenant) }}" method="POST" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" aria-label="Status tenant" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-emerald-500 focus:outline-none">
                                @if (in_array($status, ['pending', 'pending_payment'], true))
                                    <option value="" selected disabled>Menunggu pembayaran</option>
                                @endif
                                <option value="active" @selected($status === 'active')>Aktifkan</option>
                                <option value="inactive" @selected($status === 'inactive')>Nonaktifkan</option>
                                <option value="banned" @selected($status === 'banned')>Blokir</option>
                            </select>
                            <input type="text" name="status_reason" maxlength="500" placeholder="Alasan (opsional)" value="{{ $tenant->getAttribute('status_reason') }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                            <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-700 transition">Simpan status</button>
                        </form>
                        <form action="{{ route('superadmin.tenant.destroy', $tenant) }}" method="POST" class="space-y-2 border-t border-slate-200 pt-3">
                            @csrf
                            @method('DELETE')
                            <label class="block text-[10px] text-red-700">Hapus permanen — ketik nama bengkel</label>
                            <input type="text" name="confirmation" required autocomplete="off" class="w-full rounded-lg border border-red-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-red-500 focus:outline-none">
                            <button type="submit" class="w-full rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-100 transition">Hapus tenant & database</button>
                        </form>
                    </div>
                </details>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-10 text-center">
                <p class="text-sm font-semibold text-slate-900">Belum ada tenant yang terdaftar.</p>
                <p class="mt-2 text-xs text-slate-500">Tenant baru akan muncul setelah mendaftar.</p>
            </div>
        @endforelse
    </div>

    @if ($tenants->hasPages())
        <div>{{ $tenants->links() }}</div>
    @endif
</x-superadmin-layout>
