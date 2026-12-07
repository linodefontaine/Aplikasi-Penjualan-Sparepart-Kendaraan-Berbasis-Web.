<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AMAHAY - Revolusi Digital untuk Manajemen Bengkel Anda</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col justify-between selection:bg-amber-600 selection:text-white">

    <!-- Header / Navbar Publik -->
    <header class="w-full h-20 border-b border-slate-200 bg-white/90 backdrop-blur fixed top-0 z-50 flex items-center justify-between px-8 md:px-16">
        <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-amber-600 rounded-xl flex items-center justify-center shadow-sm">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                </svg>
            </div>
            <span class="text-base font-bold tracking-wider text-slate-900">AMAHAY Tenant</span>
        </div>

        <nav class="hidden md:flex items-center space-x-8 text-xs font-medium text-zinc-300">
            <a href="#fitur" class="text-zinc-300 hover:!text-white transition">Fitur</a>
            <a href="#harga" class="text-zinc-300 hover:!text-white transition">Harga</a>
            <a href="{{ route('public.bengkel') }}" class="text-zinc-300 hover:!text-white transition">Cari Bengkel</a>
        </nav>

        <div class="flex items-center space-x-4">
            <a href="{{ route('login') }}" class="text-xs font-medium text-zinc-300 hover:!text-white transition">Masuk / Login</a>
            <a href="{{ route('register') }}" class="bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold px-5 py-2.5 rounded-xl shadow-sm transition">
                Daftar Gratis
            </a>
        </div>
    </header>

    <!-- Konten Utama Landing Page -->
    <main class="flex-1 pt-32 pb-20 space-y-24">

        <!-- Hero Section -->
        <section class="max-w-6xl mx-auto px-6 text-center space-y-8">
            <div class="inline-flex items-center space-x-2 bg-amber-50 border border-amber-200 px-4 py-1.5 rounded-full text-[11px] font-medium text-amber-700">
                <span>✨ Sistem Multi-Tenant SaaS Bengkel Profesional</span>
            </div>

            <h1 class="text-4xl md:text-6xl font-extrabold text-slate-900 tracking-tight leading-tight">
                Revolusi Digital untuk <br>
                <span class="bg-gradient-to-r from-amber-600 to-orange-600 bg-clip-text text-transparent">Manajemen Bengkel Anda</span>
            </h1>

            <p class="max-w-2xl mx-auto text-sm md:text-base text-slate-500 leading-relaxed">
                Kelola antrean servis, stok sparepart, kasir POS, dan riwayat pelanggan dalam satu platform yang terintegrasi.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-2">
                <a href="{{ route('register') }}" class="w-full sm:w-auto bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs px-8 py-3.5 rounded-xl shadow-sm transition text-center">
                    Mulai Sekarang
                </a>
                <a href="{{ route('public.bengkel') }}" class="w-full sm:w-auto bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs px-8 py-3.5 rounded-xl transition text-center">
                    Cari Bengkel
                </a>
            </div>
        </section>

        <!-- Fitur Section -->
        <section id="fitur" class="max-w-6xl mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-sm space-y-2">
                    <h2 class="text-sm font-bold text-slate-900">Antrean & Work Order</h2>
                    <p class="text-xs text-slate-500">Pantau status pengerjaan servis dari antrean hingga selesai.</p>
                </div>
                <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-sm space-y-2">
                    <h2 class="text-sm font-bold text-slate-900">Kasir & Stok Sparepart</h2>
                    <p class="text-xs text-slate-500">Pencatatan penjualan, pergerakan stok, dan pembayaran terintegrasi.</p>
                </div>
                <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-sm space-y-2">
                    <h2 class="text-sm font-bold text-slate-900">Portal Konsumen</h2>
                    <p class="text-xs text-slate-500">Pelanggan dapat booking servis dan memesan sparepart secara online.</p>
                </div>
            </div>
        </section>

        <!-- Harga Section -->
        <section id="harga" class="max-w-6xl mx-auto px-6 space-y-10">
            <div class="text-center space-y-2">
                <h2 class="text-2xl font-bold text-slate-900">Paket Langganan Fleksibel</h2>
                <p class="text-xs text-slate-500">Sesuaikan paket dengan skala operasional bengkel Anda.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white border border-slate-200 p-8 rounded-3xl shadow-sm flex flex-col justify-between">
                    <div class="space-y-4">
                        <span class="text-xs font-bold text-slate-500">Starter Tenant</span>
                        <h3 class="text-3xl font-bold text-slate-900">Rp 149rb <span class="text-xs text-slate-500 font-normal">/bln</span></h3>
                        <ul class="space-y-2.5 text-xs text-slate-600 pt-4 border-t border-slate-200">
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Maksimal 2 karyawan/mekanik aktif</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Modul POS & stok terbatas</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Laporan bulanan sederhana</span></li>
                        </ul>
                    </div>
                    <div class="pt-8">
                        <a href="{{ route('register') }}" class="block w-full text-center bg-slate-50 hover:bg-slate-100 text-slate-900 text-xs font-bold py-3 rounded-xl transition border border-slate-200">Pilih Starter</a>
                    </div>
                </div>

                <div class="bg-white border-2 border-amber-500 p-8 rounded-3xl shadow-sm flex flex-col justify-between relative">
                    <div class="absolute -top-3.5 right-6 bg-amber-600 text-white text-[10px] font-bold px-3.5 py-1 rounded-full uppercase tracking-wider shadow">Paling Laris</div>
                    <div class="space-y-4">
                        <span class="text-xs font-bold text-amber-700">Pro Tenant</span>
                        <h3 class="text-3xl font-bold text-slate-900">Rp 249rb <span class="text-xs text-slate-500 font-normal">/bln</span></h3>
                        <ul class="space-y-2.5 text-xs text-slate-600 pt-4 border-t border-slate-200">
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Maksimal 10 karyawan/mekanik aktif</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Manajemen antrean dan POS</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Laporan keuangan lengkap</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Backup otomatis mingguan</span></li>
                        </ul>
                    </div>
                    <div class="pt-8">
                        <a href="{{ route('register') }}" class="block w-full text-center bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold py-3 rounded-xl shadow-sm transition">Pilih Pro Tenant</a>
                    </div>
                </div>

                <div class="bg-white border border-slate-200 p-8 rounded-3xl shadow-sm flex flex-col justify-between">
                    <div class="space-y-4">
                        <span class="text-xs font-bold text-slate-500">Enterprise</span>
                        <h3 class="text-3xl font-bold text-slate-900">Rp 499rb <span class="text-xs text-slate-500 font-normal">/bln</span></h3>
                        <ul class="space-y-2.5 text-xs text-slate-600 pt-4 border-t border-slate-200">
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Kasir dan mekanik tanpa batas</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Akses API dan integrasi</span></li>
                            <li class="flex items-center space-x-2"><span>✔️</span> <span>Dukungan prioritas 24/7</span></li>
                        </ul>
                    </div>
                    <div class="pt-8">
                        <a href="{{ route('register') }}" class="block w-full text-center bg-slate-50 hover:bg-slate-100 text-slate-900 text-xs font-bold py-3 rounded-xl transition border border-slate-200">Pilih Enterprise</a>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-8 px-8 text-center text-xs text-slate-500">
        <p>© {{ now()->year }} AMAHAY Tenant Pro. All rights reserved.</p>
    </footer>

</body>
</html>
