<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan Platform - AMAHAY Admin</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex">

    <!-- Sidebar Super Admin (5 Fitur Utama) -->
    <aside class="w-64 bg-white border-r border-slate-200 shadow-sm flex flex-col justify-between hidden md:flex">
        <div>
            <!-- Brand / Logo -->
            <div class="h-16 flex items-center px-6 border-b border-slate-200 space-x-3">
                <div class="w-7 h-7 bg-emerald-600 rounded-lg flex items-center justify-center shadow-md">
                    <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <span class="text-base font-bold tracking-wider text-slate-900">AMAHAY Admin</span>
            </div>

            <!-- Menu Sidebar -->
            <nav class="p-4 space-y-1.5 text-xs">
                <a href="/superadmin/dashboard" class="flex items-center space-x-3 px-4 py-2.5 {{ request()->routeIs('superadmin.home') ? 'bg-emerald-50 text-emerald-700 font-medium shadow-sm border border-emerald-200' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition' }}">
                    <span>📊</span>
                    <span>Dashboard Global</span>
                </a>
                <a href="/superadmin/tenant" class="flex items-center space-x-3 px-4 py-2.5 {{ request()->routeIs('superadmin.tenant') ? 'bg-emerald-50 text-emerald-700 font-medium shadow-sm border border-emerald-200' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition' }}">
                    <span>🏢</span>
                    <span>Kelola Bengkel (Tenant)</span>
                </a>
                <a href="/superadmin/laporan" class="flex items-center space-x-3 px-4 py-2.5 {{ request()->routeIs('superadmin.laporan') ? 'bg-emerald-50 text-emerald-700 font-medium shadow-sm border border-emerald-200' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition' }}">
                    <span>💵</span>
                    <span>Laporan Keuangan</span>
                </a>
                <a href="/superadmin/paket" class="flex items-center space-x-3 px-4 py-2.5 {{ request()->routeIs('superadmin.paket') ? 'bg-emerald-50 text-emerald-700 font-medium shadow-sm border border-emerald-200' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition' }}">
                    <span>📦</span>
                    <span>Manajemen Paket</span>
                </a>
                <a href="/superadmin/pengaturan" class="flex items-center space-x-3 px-4 py-2.5 {{ request()->routeIs('superadmin.pengaturan') ? 'bg-emerald-50 text-emerald-700 font-medium shadow-sm border border-emerald-200' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition' }}">
                    <span>⚙️</span>
                    <span>Pengaturan Platform</span>
                </a>
            </nav>
        </div>

        <!-- Footer Sidebar & Logout -->
        <div class="p-4 border-t border-slate-200 space-y-3">
            <div class="text-[10px] text-slate-500">
                Sistem Multi-Tenant v1.0<br>Super Admin Access
            </div>
            <a href="/" class="w-full bg-red-50 hover:bg-red-50 text-red-700 border border-red-200 text-xs font-medium py-2 px-3 rounded-xl transition flex items-center justify-center space-x-2">
                <span>🚪</span>
                <span>Keluar (Logout)</span>
            </a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">
        
        <!-- Top Navbar -->
        <header class="min-h-16 h-auto bg-white border-b border-slate-200 shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <span class="text-xs font-semibold text-slate-500 tracking-wide uppercase">Laporan Konsolidasi Finansial Platform</span>
            <div class="flex items-center space-x-2 bg-slate-50 px-3 py-1.5 rounded-full border border-slate-200 text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span class="text-slate-900 font-medium">Admin Line (Super Admin)</span>
            </div>
        </header>

        <nav aria-label="Navigasi Super Admin" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-3 text-xs text-slate-500">
            <a href="{{ route('superadmin.home') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Dashboard</a>
            <a href="{{ route('superadmin.tenant') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Tenant</a>
            <a href="{{ route('superadmin.laporan') }}" class="shrink-0 rounded-lg bg-emerald-50 px-3 py-2 text-emerald-700 ring-1 ring-emerald-500/30">Laporan</a>
            <a href="{{ route('superadmin.paket') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Paket</a>
            <a href="{{ route('superadmin.pengaturan') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Pengaturan</a>
        </nav>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-lg font-bold text-slate-900 tracking-wide">Laporan Keuangan & Aktivitas Tenant</h1>
                    <p class="mt-1 text-xs text-slate-500">Omset hanya menghitung transaksi selesai pada tenant aktif yang databasenya dapat dibaca.</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs">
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
                <div class="rounded-xl border border-yellow-700/50 bg-yellow-950/30 px-4 py-3 text-xs text-amber-700">
                    Laporan belum lengkap. Database tidak dapat dibaca:
                    {{ implode(', ', $unavailableTenantNames) }}
                </div>
            @endif

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Rincian Omset per Bengkel</h2>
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
                                <tr>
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
        </div>
    </main>

</body>
</html>