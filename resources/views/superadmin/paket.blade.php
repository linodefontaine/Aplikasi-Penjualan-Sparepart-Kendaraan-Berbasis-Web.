<x-superadmin-layout
    title="Manajemen Paket - AMAHAY Admin"
    headerTitle="Manajemen Paket & Harga"
    contentClass="min-w-0 p-4 sm:p-6 lg:p-8 space-y-8 flex-1"
>
    <!-- Bagian 1: Pengaturan Harga Langganan SaaS -->
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pengaturan Harga Langganan SaaS</h2>
                <p class="text-xs text-slate-500 mt-0.5">Atur struktur biaya, limit fitur, dan harga per paket layanan untuk tenant bengkel.</p>
            </div>
            <a href="{{ route('superadmin.paket.create') }}" class="inline-flex w-fit items-center bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow-sm transition">
                + Daftarkan Paket Baru
            </a>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
            @forelse ($plans as $slug => $plan)
                <article class="relative flex flex-col justify-between rounded-2xl border {{ $plan['is_recommended'] ? 'border-2 border-[#D97706]' : 'border-slate-200' }} bg-white p-6 shadow-sm">
                    @if ($plan['is_recommended'])
                    <span class="absolute -top-3 right-5 rounded-full border border-[#D97706]/30 bg-[#D97706]/15 px-3 py-0.5 text-[9px] font-bold uppercase tracking-wider text-[#D97706]">Rekomendasi</span>
                    @endif
                    <div>
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-900">{{ $plan['name'] }}</h3>
                            <span class="rounded-full px-2 py-1 text-[9px] font-semibold {{ $plan['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $plan['is_active'] ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="text-2xl font-bold text-slate-900">Rp {{ number_format($plan['amount'], 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">/bln</span></p>
                        <p class="mt-4 text-[11px] text-slate-500">Kasir: {{ $plan['cashier_limit'] ?? 'Tanpa batas' }} · Mekanik: {{ $plan['mechanic_limit'] ?? 'Tanpa batas' }}</p>
                        <ul class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-xs text-slate-600">
                            @foreach ($plan['benefits'] as $benefit)
                                <li class="flex items-start gap-2"><span class="text-emerald-700">✔</span><span>{{ $benefit }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('superadmin.paket.edit', ['slug' => $slug]) }}" class="mt-6 block rounded-xl border border-slate-200 bg-slate-50 py-2 text-center text-xs font-medium text-slate-900 transition hover:border-emerald-500 hover:bg-emerald-50/40">
                        Edit Paket {{ ucfirst($slug) }}
                    </a>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 bg-white p-6 text-xs text-slate-500">Belum ada paket langganan.</p>
            @endforelse
        </div>
    </div>

    <!-- Bagian 2: Tabel Distribusi Pengguna Aktif -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Distribusi Tenant dan Akun Tenant</h3>
            <p class="mt-1 text-xs text-slate-500">Akun dihitung dari Owner, Kasir, dan Mekanik yang terhubung ke tenant aktif.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200 pb-2">
                    <tr>
                        <th class="pb-3">Nama Paket</th>
                        <th class="pb-3 text-right">Tenant Aktif</th>
                        <th class="pb-3 text-right">Akun Tenant</th>
                        <th class="pb-3 text-right">Estimasi Nilai Paket / Bulan</th>
                        <th class="pb-3 text-right">Nonaktif / Diblokir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($packageDistribution as $plan)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 font-bold text-slate-900">{{ $plan['label'] }}</td>
                            <td class="py-3.5 text-right text-slate-600">{{ number_format($plan['active_tenant_count']) }}</td>
                            <td class="py-3.5 text-right text-slate-600">{{ number_format($plan['active_user_count']) }}</td>
                            <td class="py-3.5 text-right font-mono text-slate-600">Rp {{ number_format($plan['estimated_monthly_value'], 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right text-slate-600">{{ number_format($plan['inactive_tenant_count']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-superadmin-layout>
