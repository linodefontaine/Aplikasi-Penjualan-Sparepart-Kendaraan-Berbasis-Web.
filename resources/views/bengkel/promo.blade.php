<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promo Bengkel - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>

<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex flex-col justify-between">

    <div>
        <!-- Navbar Atas -->
        <header
            class="border-b border-slate-200 bg-slate-50 backdrop-blur sticky top-0 z-50 flex items-center justify-between gap-2 px-4 py-3 sm:px-6 sm:py-4">
            <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                <a href="{{ route('user.menu') }}"
                    class="text-xs bg-[#27272A] border border-[#3F3F46] px-3 py-1.5 rounded-lg text-zinc-300 hover:!text-white transition">
                    ← Kembali ke Menu
                </a>
                <span class="text-sm font-bold text-slate-900 hidden md:inline">Promo & Voucher Spesial</span>
            </div>
            <!-- User Profile Pill -->
            <div class="relative">
                <button onclick="toggleDropdown()"
                    class="flex max-w-[45vw] shrink-0 items-center gap-2 rounded-full border border-[#3F3F46] bg-[#27272A] px-3 py-1.5 text-sm !text-white cursor-pointer transition hover:bg-[#3F3F46] hover:!text-white focus:outline-none">
                    <div class="w-6 h-6 bg-[#DC2626] rounded-full flex items-center justify-center font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <span class="max-w-[25vw] truncate text-sm font-medium !text-white">{{ auth()->user()->name }}</span>
                    <svg class="w-3 h-3 text-[#A1A1AA]" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <div id="profile-dropdown"
                    class="absolute right-0 mt-2 w-56 rounded-2xl border border-[#E4E4E7] bg-white py-2 text-sm text-[#18181B] shadow-lg hidden z-50">
                    <div class="px-4 py-2 border-b border-slate-200">
                        <p class="font-bold text-[#18181B]">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-[#71717A]">{{ auth()->user()->phone ?: auth()->user()->email }}</p>
                    </div>
                   <a href="{{ route('user.profil.edit') }}" class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">⚙️ Edit Profil & Motor</a>
                    <a href="{{ route('user.riwayat') }}"
                        class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">📜 Riwayat
                        Servis Saya</a>
                    <div class="border-t border-slate-200 my-1"></div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="block w-full text-left px-4 py-2 text-red-700 hover:bg-red-50 transition font-medium">🚪 Keluar (Logout)</button>
                    </form>
                </div>
            </div>
        </header>

        <nav aria-label="Navigasi konsumen" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 px-4 py-2 text-xs text-slate-500">
            <a href="{{ route('user.menu') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Cari Bengkel</a>
            <a href="{{ route('user.cek.servis') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Cek Status</a>
            <a href="{{ route('user.promo') }}" class="shrink-0 rounded-lg bg-white px-3 py-2 !text-[#DC2626] hover:!text-[#EF4444]">Promo</a>
            <a href="{{ route('user.riwayat') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Riwayat</a>
        </nav>

        <!-- Main Content -->
        <main class="max-w-6xl mx-auto px-4 py-8 sm:px-6 sm:py-10">

            <div class="text-center mb-10">
                <h1 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">Promo Servis & Sparepart Motor</h1>
                <p class="text-xs text-slate-500">Nikmati potongan harga menarik dan cashback khusus pengguna platform
                    AMAHAY.</p>
            </div>

            <!-- Grid Promo Cards -->
            @php
                $endOfMonthLabel = now('Asia/Jakarta')->endOfMonth()->locale('id')->translatedFormat('d F Y');
                $endOfYearLabel = '31 Desember '.now('Asia/Jakarta')->year;
            @endphp
            <p id="voucher-status" role="status" class="hidden mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700 text-center"></p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Promo 1 -->
                <div
                    class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div
                        class="absolute top-0 right-0 bg-amber-600 text-white text-[10px] font-bold px-3 py-1 rounded-bl-xl">
                        DISKON 25%
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 mb-1 block">Bengkel Maju Jaya</span>
                        <h3 class="text-sm font-bold text-slate-900 mb-2">Paket Ganti Oli + Tune Up</h3>
                        <p class="text-xs text-slate-500 mb-4">Dapatkan gratis pembersihan injektor setiap pengambilan
                            paket servis lengkap.</p>
                        <div class="text-xs text-amber-700 font-medium mb-4">🕒 Berlaku s.d. {{ $endOfMonthLabel }}</div>
                    </div>
                    <button type="button" onclick="claimVoucher('AMAHAY-OLI25', this)"
                        class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-2.5 rounded-xl text-xs transition shadow-sm">
                        Klaim Voucher 🎟️
                    </button>
                </div>

                <!-- Promo 2 -->
                <div
                    class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div
                        class="absolute top-0 right-0 bg-green-600 text-white text-[10px] font-bold px-3 py-1 rounded-bl-xl">
                        CASHBACK 15K
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 mb-1 block">Abadi Motor</span>
                        <h3 class="text-sm font-bold text-slate-900 mb-2">Spesial Servis CVT Matik</h3>
                        <p class="text-xs text-slate-500 mb-4">Tarikan motor lebih enteng dengan grease dan pembersihan
                            CVT standar pabrik.</p>
                        <div class="text-xs text-amber-700 font-medium mb-4">🕒 Berlaku s.d. {{ $endOfYearLabel }}</div>
                    </div>
                    <button type="button" onclick="claimVoucher('AMAHAY-CVT15', this)"
                        class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-2.5 rounded-xl text-xs transition shadow-sm">
                        Klaim Voucher 🎟️
                    </button>
                </div>

                <!-- Promo 3 -->
                <div
                    class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden">
                    <div
                        class="absolute top-0 right-0 bg-yellow-600 text-white text-[10px] font-bold px-3 py-1 rounded-bl-xl">
                        BUNDLE DEAL
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 mb-1 block">Satria Speed Workshop</span>
                        <h3 class="text-sm font-bold text-slate-900 mb-2">Paket Rantai & Kampas Rem</h3>
                        <p class="text-xs text-slate-500 mb-4">Potongan harga langsung untuk pembelian suku cadang asli
                            dan ongkos pasang.</p>
                        <div class="text-xs text-amber-700 font-medium mb-4">🕒 Kuota Terbatas · {{ now('Asia/Jakarta')->year }}</div>
                    </div>
                    <button type="button" onclick="claimVoucher('AMAHAY-REM20', this)"
                        class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-2.5 rounded-xl text-xs transition shadow-sm">
                        Klaim Voucher 🎟️
                    </button>
                </div>

            </div>

        </main>
    </div>

    <!-- Footer -->
    <footer
        class="border-t border-slate-200 py-4 px-6 text-center text-[11px] text-slate-500 flex justify-between max-w-6xl mx-auto w-full mt-12">
        <span>© AMAHAY {{ now()->year }}</span>
        <span>SaaS Manajemen Bengkel & Konsumen Portal</span>
    </footer>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('profile-dropdown');
            dropdown.classList.toggle('hidden');
        }

        function claimVoucher(code, button) {
            const statusEl = document.getElementById('voucher-status');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(code).catch(() => {});
            }
            if (statusEl) {
                statusEl.textContent = `Kode voucher ${code} siap digunakan saat booking atau di kasir bengkel.`;
                statusEl.classList.remove('hidden');
            }
            if (button) {
                button.textContent = `Tersimpan: ${code}`;
            }
        }

        window.addEventListener('click', function (e) {
            const dropdown = document.getElementById('profile-dropdown');
            const button = dropdown.previousElementSibling;
            if (!button.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>
</body>

</html>