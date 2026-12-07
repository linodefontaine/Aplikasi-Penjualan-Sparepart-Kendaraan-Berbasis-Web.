<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AMAHAY - Sistem Manajemen Bengkel & Portal Konsumen</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="bg-slate-50 text-slate-900 font-sans selection:bg-amber-600 selection:text-white">

    <!-- =====================================================
         NAVBAR
    ====================================================== -->
    <header class="border-b border-slate-200 bg-white shadow-sm backdrop-blur sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">

            <!-- Brand Logo -->
            <a href="{{ route('home') }}" class="flex items-center space-x-2.5 group">
                <div class="w-8 h-8 bg-amber-600 rounded-lg flex items-center justify-center shadow-lg shadow-amber-950/30 group-hover:bg-amber-700 transition">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <span class="text-lg font-bold tracking-wider text-slate-900">AMA<span class="text-amber-700">HAY</span></span>
            </a>

            <!-- Nav Links -->
            <nav class="hidden md:flex items-center space-x-8 text-xs font-medium text-zinc-300">
                <a href="#fitur" class="text-zinc-300 hover:!text-white transition">Fitur</a>
                <a href="#cara-kerja" class="text-zinc-300 hover:!text-white transition">Cara Kerja</a>
                <a href="#paket" class="text-zinc-300 hover:!text-white transition">Paket</a>
                <a href="{{ route('public.bengkel') }}" class="text-zinc-300 hover:!text-white transition">Cari Bengkel Publik</a>
            </nav>

            <!-- Auth Buttons -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('login') }}" class="text-xs font-medium text-zinc-300 hover:!text-white px-4 py-2 transition">
                    Login
                </a>
                <a href="{{ route('register') }}" class="text-xs font-medium bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-xl shadow-lg shadow-amber-950/30 transition">
                    Daftar Gratis
                </a>
            </div>

        </div>
    </header>


    <!-- =====================================================
         HERO SECTION
    ====================================================== -->
    <main>
        <section class="max-w-6xl mx-auto px-6 py-16 md:py-24 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

            <!-- Hero Copy -->
            <div class="space-y-6">
                <div class="inline-block text-[11px] font-semibold tracking-wider text-amber-700 bg-amber-50 px-3 py-1 rounded-full uppercase border border-amber-200">
                    Sistem Manajemen Bengkel
                </div>

                <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Revolusi Digital untuk <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-600 to-orange-600">Manajemen Bengkel Anda</span>
                </h1>

                <p class="text-sm text-slate-500 leading-relaxed max-w-lg">
                    Kelola operasional bengkel dengan lebih mudah. Atur antrean, mekanik, sparepart, transaksi, hingga laporan dalam satu sistem terintegrasi.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('register') }}" class="bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-6 py-3 rounded-xl shadow-lg shadow-amber-950/30 transition">
                        Mulai Sekarang
                    </a>
                    <a href="#fitur" class="bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 font-medium text-xs px-6 py-3 rounded-xl transition">
                        Lihat Fitur
                    </a>
                </div>
            </div>

            <!-- Dashboard Preview -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative">
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 text-xs mb-4">
                    <span class="font-bold text-slate-900">Pratinjau Dashboard</span>
                    <span class="font-semibold text-[#DC2626]">Data Live Platform AMAHAY</span>
                </div>

                @php
                    $maxActivity = max(1, max(array_column($statistics['weeklyActivity'], 'activity')));
                @endphp
                <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-slate-900">Aktivitas 7 hari terakhir</span>
                    <span class="text-slate-500">Servis + transaksi lunas</span>
                </div>
                <div class="grid h-36 grid-cols-7 gap-2 rounded-xl bg-[#18181B] px-3 pt-3 pb-2">
                    @foreach ($statistics['weeklyActivity'] as $day)
                        @php
                            $barHeight = $day['activity'] === 0 ? 8 : max(14, (int) round($day['activity'] / $maxActivity * 100));
                        @endphp
                        <div class="flex min-w-0 flex-col items-center justify-end gap-1">
                            <span class="text-[10px] font-semibold text-white">{{ number_format($day['activity'], 0, ',', '.') }}</span>
                            <div
                                role="img"
                                aria-label="{{ $day['label'] }}: {{ $day['workOrders'] }} servis dan {{ $day['completedPayments'] }} transaksi lunas"
                                title="{{ $day['date'] }} · {{ $day['workOrders'] }} servis · {{ $day['completedPayments'] }} transaksi lunas"
                                class="w-full rounded-t bg-[#DC2626] transition hover:bg-[#B91C1C]"
                                style="height: {{ $barHeight }}%"
                            ></div>
                            <span class="text-[10px] text-zinc-300">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <small class="mb-1 block text-xs text-slate-500">Bengkel Mitra Aktif</small>
                        <strong class="text-lg font-bold text-slate-900">{{ number_format($statistics['activeWorkshopCount'], 0, ',', '.') }}</strong>
                        <span class="mt-0.5 block text-xs text-slate-500">Status aktif</span>
                    </div>
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <small class="mb-1 block text-xs text-slate-500">Servis &amp; Antrean</small>
                        <strong class="text-lg font-bold text-slate-900">{{ number_format($statistics['totalWorkOrders'], 0, ',', '.') }}</strong>
                        <span class="mt-0.5 block text-xs text-slate-500">Seluruh Work Order</span>
                    </div>
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <small class="mb-1 block text-xs text-slate-500">Transaksi Selesai</small>
                        <strong class="text-lg font-bold text-slate-900">{{ number_format($statistics['completedPayments'], 0, ',', '.') }}</strong>
                        <span class="mt-0.5 block text-xs text-slate-500">Pembayaran lunas</span>
                    </div>
                </div>
            </div>

        </section>


        <!-- =====================================================
             STATISTICS BANNER
        ====================================================== -->
        <section class="border-y border-slate-200 bg-white py-10">
            <div class="max-w-6xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                <div class="space-y-1">
                    <small class="text-xs text-slate-500">Total Kendaraan</small>
                    <strong class="text-xl font-extrabold text-slate-900 block">{{ number_format($statistics['totalVehicles'], 0, ',', '.') }}</strong>
                    <p class="text-[11px] text-slate-500 font-medium">{{ $statistics['description'] }}</p>
                </div>
                <div class="space-y-1">
                    <small class="text-xs text-slate-500">Transaksi Selesai</small>
                    <strong class="text-xl font-extrabold text-slate-900 block">{{ number_format($statistics['completedTransactions'], 0, ',', '.') }}</strong>
                    <p class="text-[11px] text-slate-500 font-medium">{{ $statistics['description'] }}</p>
                </div>
                <div class="space-y-1">
                    <small class="text-xs text-slate-500">Sparepart Terjual</small>
                    <strong class="text-xl font-extrabold text-slate-900 block">{{ number_format($statistics['sparePartsSold'], 0, ',', '.') }}</strong>
                    <p class="text-[11px] text-slate-500 font-medium">{{ $statistics['description'] }}</p>
                </div>
                <div class="space-y-1">
                    <small class="text-xs text-slate-500">Pendapatan</small>
                    <strong class="text-xl font-extrabold text-slate-900 block">Rp {{ number_format($statistics['revenue'], 0, ',', '.') }}</strong>
                    <p class="text-[11px] text-slate-500 font-medium">{{ $statistics['description'] }}</p>
                </div>
            </div>
        </section>


        <!-- =====================================================
             FITUR UTAMA
        ====================================================== -->
        <section class="py-20" id="fitur">
            <div class="max-w-6xl mx-auto px-6">

                <div class="text-center max-w-xl mx-auto mb-16">
                    <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider bg-amber-50 px-3 py-1 rounded-full border border-amber-200">Fitur Utama</span>
                    <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mt-3 mb-2">Semua yang Dibutuhkan Bengkel Anda</h2>
                    <p class="text-xs text-slate-500">Kelola berbagai aktivitas bengkel dari satu sistem yang terintegrasi.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl space-y-3">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-700 font-bold rounded-xl flex items-center justify-center border border-amber-200">A</div>
                        <h3 class="text-sm font-bold text-slate-900">Antrean Kendaraan</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Kelola antrean kendaraan dan pantau status servis dengan mudah.</p>
                    </div>

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl space-y-3">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-700 font-bold rounded-xl flex items-center justify-center border border-amber-200">S</div>
                        <h3 class="text-sm font-bold text-slate-900">Manajemen Sparepart</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Pantau stok sparepart, barang masuk, barang keluar, dan persediaan.</p>
                    </div>

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl space-y-3">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-700 font-bold rounded-xl flex items-center justify-center border border-amber-200">K</div>
                        <h3 class="text-sm font-bold text-slate-900">Kasir & Transaksi</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Proses transaksi pelanggan dengan pencatatan yang lebih teratur.</p>
                    </div>

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl space-y-3">
                        <div class="w-10 h-10 bg-amber-400/10 text-amber-700 font-bold rounded-xl flex items-center justify-center border border-amber-200">M</div>
                        <h3 class="text-sm font-bold text-slate-900">Manajemen Mekanik</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Atur mekanik dan pekerjaan servis secara lebih terstruktur.</p>
                    </div>

                </div>

            </div>
        </section>


        <!-- =====================================================
             CARA KERJA
        ====================================================== -->
        <section class="py-20 bg-white border-y border-slate-200" id="cara-kerja">
            <div class="max-w-6xl mx-auto px-6">

                <div class="text-center max-w-xl mx-auto mb-16">
                    <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider bg-amber-50 px-3 py-1 rounded-full border border-amber-200">Cara Kerja</span>
                    <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mt-3 mb-2">Sederhana untuk Digunakan</h2>
                    <p class="text-xs text-slate-500">Semua aktivitas operasional bengkel dikelola melalui beberapa langkah sederhana.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl relative space-y-3">
                        <span class="text-3xl font-black text-amber-700/35 block">01</span>
                        <h3 class="text-sm font-bold text-slate-900">Catat Kendaraan</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Masukkan data pelanggan dan kendaraan yang datang ke bengkel.</p>
                    </div>

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl relative space-y-3">
                        <span class="text-3xl font-black text-amber-700/35 block">02</span>
                        <h3 class="text-sm font-bold text-slate-900">Proses Servis</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Mekanik mengerjakan servis dan seluruh proses dapat dipantau.</p>
                    </div>

                    <div class="bg-white border border-slate-200 p-6 rounded-2xl relative space-y-3">
                        <span class="text-3xl font-black text-amber-700/35 block">03</span>
                        <h3 class="text-sm font-bold text-slate-900">Selesaikan Transaksi</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">Kasir mencatat transaksi dan pelanggan dapat menyelesaikan pembayaran.</p>
                    </div>

                </div>

            </div>
        </section>


        <!-- =====================================================
             PAKET / PRICING
        ====================================================== -->
        @php
            $displayPlans = ! empty($plans ?? [])
                ? $plans
                : [
                    'starter' => [
                        'name' => 'Starter Tenant',
                        'amount' => 149000,
                        'benefits' => [
                            'Maksimal 2 karyawan/mekanik aktif.',
                            'Modul POS & stok terbatas.',
                            'Laporan bulanan sederhana.',
                        ],
                        'is_recommended' => false,
                    ],
                    'pro' => [
                        'name' => 'Pro Tenant',
                        'amount' => 249000,
                        'benefits' => [
                            'Maksimal 10 karyawan/mekanik aktif.',
                            'Manajemen antrean dan POS.',
                            'Laporan keuangan lengkap.',
                            'Backup otomatis mingguan.',
                        ],
                        'is_recommended' => true,
                    ],
                    'enterprise' => [
                        'name' => 'Enterprise',
                        'amount' => 499000,
                        'benefits' => [
                            'Kasir dan mekanik tanpa batas.',
                            'Akses API dan integrasi.',
                            'Dukungan prioritas 24/7.',
                            'Domain dan identitas bengkel khusus.',
                        ],
                        'is_recommended' => false,
                    ],
                ];
        @endphp
        <section class="py-20" id="paket">
            <div class="max-w-6xl mx-auto px-6">

                <div class="text-center max-w-xl mx-auto mb-16">
                    <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider bg-amber-50 px-3 py-1 rounded-full border border-amber-200">Pilihan Paket</span>
                    <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mt-3 mb-2">Paket yang Sesuai untuk Bengkel Anda</h2>
                    <p class="text-xs text-slate-500">Pilih paket sesuai kebutuhan operasional bengkel Anda.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
                    @foreach ($displayPlans as $plan)
                        @php
                            $isRecommended = (bool) ($plan['is_recommended'] ?? false);
                            $amount = (int) ($plan['amount'] ?? 0);
                            $priceDisplay = $amount >= 1000 && $amount % 1000 === 0
                                ? 'Rp '.number_format($amount / 1000, 0, ',', '.').'rb'
                                : 'Rp '.number_format($amount, 0, ',', '.');
                        @endphp
                        <div class="bg-white {{ $isRecommended ? 'border-2 border-amber-400 relative shadow-sm shadow-amber-950/20' : 'border border-slate-200' }} p-8 rounded-3xl flex flex-col justify-between">
                            @if ($isRecommended)
                                <div class="absolute -top-3 left-1/2 -translate-x-1/2 bg-amber-600 text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                                    Paling Populer
                                </div>
                            @endif
                            <div class="space-y-4 {{ $isRecommended ? 'pt-2' : '' }}">
                                <div class="text-sm font-bold text-slate-900">{{ $plan['name'] }}</div>
                                <div class="text-3xl font-black text-slate-900">{{ $priceDisplay }} <span class="text-xs font-normal text-slate-500">/bulan</span></div>
                                <ul class="space-y-2 text-xs text-slate-600 pt-4 border-t border-slate-200">
                                    @foreach ($plan['benefits'] ?? [] as $benefit)
                                        <li>✓ {{ $benefit }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <a href="{{ route('register') }}" class="mt-8 block text-center {{ $isRecommended ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-lg shadow-amber-950/30' : 'bg-amber-600 hover:bg-amber-700 text-white' }} font-medium py-3 rounded-xl text-xs transition">
                                Pilih Paket
                            </a>
                        </div>
                    @endforeach
                </div>

            </div>
        </section>


        <!-- =====================================================
             CTA SECTION
        ====================================================== -->
        <section class="max-w-6xl mx-auto px-6 pb-20">
            <div class="bg-gradient-to-r from-amber-50 via-white to-amber-50 border border-amber-200 p-10 md:p-14 rounded-3xl text-center space-y-4 shadow-sm">
                <h2 class="text-xl md:text-2xl font-bold text-slate-900">Siap Mengelola Bengkel Lebih Mudah?</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Mulai gunakan AMAHAY untuk membantu mengelola operasional bengkel Anda.</p>
                <div class="pt-2">
                    <a href="{{ route('register') }}" class="inline-block bg-amber-600 hover:bg-amber-700 text-white font-medium text-xs px-8 py-3 rounded-xl shadow-lg shadow-amber-950/30 transition">
                        Mulai Sekarang
                    </a>
                </div>
            </div>
        </section>
    </main>


    <!-- =====================================================
         FOOTER
    ====================================================== -->
    <footer class="border-t border-slate-200 py-6 px-6">
        <div class="max-w-6xl mx-auto flex flex-col md:flex-row items-center justify-between text-xs text-slate-500 gap-3">
            <div>
                © {{ now()->year }} <strong>AMAHAY</strong> — Sistem Manajemen Bengkel
            </div>
            <div>
                Semua hak dilindungi.
            </div>
        </div>
    </footer>

</body>
</html>
