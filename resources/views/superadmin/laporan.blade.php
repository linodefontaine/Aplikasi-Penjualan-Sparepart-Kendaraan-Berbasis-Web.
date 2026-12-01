<x-superadmin-layout
    title="Laporan Keuangan Platform - AMAHAY Admin"
    headerTitle="Laporan Konsolidasi Finansial Platform"
>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-slate-900 tracking-wide">Laporan Keuangan & Aktivitas Tenant</h2>
            <p class="mt-1 text-xs text-slate-500">Omset hanya menghitung transaksi selesai pada tenant aktif yang databasenya dapat dibaca.</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs shadow-sm">
            <span class="text-slate-500">Periode:</span>
            <span class="ml-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1 font-bold text-slate-900">{{ $monthLabel }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
        <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Omset Tenant Bulan Ini</p>
            <h3 class="text-2xl font-bold text-slate-900">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-500">{{ number_format($monthlyInvoiceCount) }} nota selesai</p>
        </div>
        <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Estimasi Nilai Paket Aktif</p>
            <h3 class="text-2xl font-bold text-emerald-700">Rp {{ number_format($estimatedMonthlySubscriptions, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-500">Perkiraan dari harga paket, bukan pembayaran yang tercatat.</p>
        </div>
        <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Servis Bulan Ini</p>
            <h3 class="text-2xl font-bold text-slate-900">{{ number_format($monthlyWorkOrderCount) }} Servis</h3>
            <p class="text-[11px] text-slate-500">Database tenant terbaca {{ $availableDatabaseCount }} dari {{ $activeTenantCount }}</p>
        </div>
    </div>

    @if ($unavailableTenantNames !== [])
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-700">
            Laporan belum lengkap. Database tidak dapat dibaca:
            {{ implode(', ', $unavailableTenantNames) }}
        </div>
    @endif

    <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <h3 class="text-sm font-semibold text-slate-900">Rincian Omset per Bengkel</h3>
            <p class="mt-1 text-xs text-slate-500">Nilai berasal dari tabel penjualan tenant; angka kontrak tidak tersedia sebagai pembayaran.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-xs text-slate-600">
                <thead class="border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="pb-3">Bengkel</th>
                        <th class="pb-3">Paket</th>
                        <th class="pb-3 text-right">Servis</th>
                        <th class="pb-3 text-right">Nota Selesai</th>
                        <th class="pb-3 text-right">Omset Bulan Ini</th>
                        <th class="pb-3">SPK Terbaru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($tenantReportRows as $row)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 font-semibold text-slate-900">{{ $row['tenant']->getAttribute('tenant_name') }}</td>
                            <td class="py-3">{{ ucfirst((string) $row['tenant']->getAttribute('package')) }}</td>
                            <td class="py-3 text-right">{{ number_format($row['work_order_count']) }}</td>
                            <td class="py-3 text-right">{{ number_format($row['invoice_count']) }}</td>
                            <td class="py-3 text-right font-mono">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                            <td class="py-3">
                                @forelse ($row['recent_work_orders'] as $workOrderNumber)
                                    <span class="block font-mono text-[10px]">{{ $workOrderNumber }}</span>
                                @empty
                                    <span class="text-slate-500">Belum ada SPK</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data tenant aktif yang dapat dilaporkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-superadmin-layout>
