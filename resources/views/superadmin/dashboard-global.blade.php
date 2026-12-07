<x-superadmin-layout
    title="Dashboard Global - AMAHAY Admin"
    headerTitle="Dashboard Ringkasan Global Platform"
>
    <!-- Judul Halaman -->
    <div>
        <h2 class="text-lg font-bold text-slate-900 tracking-wide">Ringkasan Ekosistem SaaS AMAHAY</h2>
        <p class="text-xs text-slate-500 mt-0.5">Ringkasan dari data tenant yang aktif dan dapat dibaca pada periode {{ $monthLabel }}.</p>
    </div>

    <!-- 4 Kartu Metrik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-[#18181B] border border-[#D97706]/30 p-6 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Total Tenant Terdaftar</p>
            <h3 class="text-2xl font-bold text-[#D97706]">{{ $tenantCount }} Bengkel</h3>
            <p class="text-[11px] text-[#A1A1AA] font-medium">{{ $activeTenantCount }} tenant aktif</p>
        </div>
        <div class="bg-[#18181B] border border-[#D97706]/30 p-6 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Omset Tenant Bulan Ini</p>
            <h3 class="text-2xl font-bold text-[#D97706]">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-[#A1A1AA] font-medium">Dari transaksi selesai di database tenant</p>
        </div>
        <div class="bg-[#18181B] border border-[#D97706]/30 p-6 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Servis Bulan Ini</p>
            <h3 class="text-2xl font-bold text-[#D97706]">{{ number_format($monthlyWorkOrderCount) }} Servis</h3>
            <p class="text-[11px] text-[#A1A1AA] font-medium">{{ number_format($monthlyInvoiceCount) }} nota selesai · {{ $monthLabel }}</p>
        </div>
        <div class="bg-[#18181B] border border-[#D97706]/30 p-6 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Pemantauan Server</p>
            <h3 class="text-2xl font-bold text-[#D97706]">Tidak diukur</h3>
            <p class="text-[11px] text-[#A1A1AA] font-medium">Pemantauan uptime belum dikonfigurasi.</p>
        </div>
    </div>

    @if ($unavailableTenantNames !== [])
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-700">
            Data belum lengkap: database {{ count($unavailableTenantNames) }} tenant aktif tidak dapat dibaca.
        </div>
    @endif

    <!-- Aktivitas Terbaru & Ketersediaan Data -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-semibold text-slate-900">Aktivitas & Pendaftaran Terbaru</h3>
            <div class="space-y-3 text-xs text-slate-600">
                @forelse ($recentTenants as $tenant)
                    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-3 last:border-0">
                        <div class="min-w-0">
                            <p class="break-words font-bold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</p>
                            <p class="text-[10px] text-slate-500">
                                Terdaftar dengan paket {{ ucfirst((string) $tenant->getAttribute('package')) }}
                            </p>
                        </div>
                        <span class="shrink-0 text-[10px] text-slate-500">{{ $tenant->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="py-4 text-xs text-slate-500">Belum ada tenant yang terdaftar.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-semibold text-slate-900">Ketersediaan Database Tenant</h3>
            <div class="space-y-3 pt-1 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Database tenant terbaca</span>
                    <span class="font-medium text-slate-900">{{ $availableDatabaseCount }} / {{ $activeTenantCount }}</span>
                </div>
                <p class="text-slate-500">Angka ini menunjukkan keberhasilan pembacaan saat halaman dimuat, bukan metrik uptime.</p>
                <p class="text-slate-500">Estimasi nilai paket aktif: Rp {{ number_format($estimatedMonthlySubscriptions, 0, ',', '.') }} / bulan. Bukan bukti pembayaran.</p>
            </div>
        </div>
    </div>
</x-superadmin-layout>
