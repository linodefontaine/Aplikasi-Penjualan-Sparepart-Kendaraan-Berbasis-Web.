<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Paket - AMAHAY Admin</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex">

    <!-- Sidebar Super Admin (5 Fitur Sesuai Rencana) -->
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

        <!-- Footer Sidebar & Tombol Logout -->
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
            <span class="text-xs font-semibold text-slate-500 tracking-wide">Manajemen Paket & Harga</span>
            <div class="flex items-center space-x-2 bg-slate-50 px-3 py-1 rounded-full border border-slate-200 text-xs">
                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-[10px]">A</span>
                <span class="text-slate-900 font-medium">Admin Platform</span>
            </div>
        </header>

        <nav aria-label="Navigasi Super Admin" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-3 text-xs text-slate-500">
            <a href="{{ route('superadmin.home') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Dashboard</a>
            <a href="{{ route('superadmin.tenant') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Tenant</a>
            <a href="{{ route('superadmin.laporan') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Laporan</a>
            <a href="{{ route('superadmin.paket') }}" class="shrink-0 rounded-lg bg-emerald-50 px-3 py-2 text-emerald-700 ring-1 ring-emerald-500/30">Paket</a>
            <a href="{{ route('superadmin.pengaturan') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Pengaturan</a>
        </nav>

        <!-- Area Konten Utama -->
        <div class="min-w-0 p-4 sm:p-6 lg:p-8 space-y-8">
            
            <!-- Bagian 1: Pengaturan Harga Langganan SaaS -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-base font-bold text-slate-900">Pengaturan Harga Langganan SaaS</h1>
                        <p class="text-xs text-slate-500 mt-0.5">Atur struktur biaya, limit fitur, dan harga per paket layanan untuk tenant bengkel.</p>
                    </div>
                    <a href="{{ route('superadmin.paket.create') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow transition">
                        + Daftarkan Paket Baru
                    </a>
                </div>

                @if (session('success'))
                    <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
                @endif

                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                    @forelse ($plans as $slug => $plan)
                        <article class="relative flex flex-col justify-between rounded-2xl border {{ $plan['is_recommended'] ? 'border-2 border-emerald-600' : 'border-slate-200' }} bg-white p-6 shadow-sm">
                            @if ($plan['is_recommended'])
                                <span class="absolute -top-3 right-5 rounded-full bg-emerald-600 px-3 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white">Rekomendasi</span>
                            @endif
                            <div>
                                <div class="mb-3 flex items-center justify-between gap-2">
                                    <h2 class="text-sm font-bold text-slate-900">{{ $plan['name'] }}</h2>
                                    <span class="rounded-full px-2 py-1 text-[9px] {{ $plan['is_active'] ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }}">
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
                            <a href="{{ route('superadmin.paket.edit', ['slug' => $slug]) }}" class="mt-6 block rounded-xl border border-slate-200 bg-slate-50 py-2 text-center text-xs font-medium text-slate-900 transition hover:border-emerald-500 hover:text-slate-900">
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
                                <tr class="hover:bg-slate-50">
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

        </div>
    </main>

</body>
</html>