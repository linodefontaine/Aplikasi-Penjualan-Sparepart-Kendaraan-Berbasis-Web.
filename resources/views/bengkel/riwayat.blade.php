<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Servis - AMAHAY</title>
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
                <span class="text-sm font-bold text-slate-900 hidden md:inline">Riwayat Servis & Transaksi</span>
            </div>
            <!-- User Profile dengan Dropdown Klik -->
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
            <a href="{{ route('user.promo') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Promo</a>
            <a href="{{ route('user.riwayat') }}" class="shrink-0 rounded-lg bg-white px-3 py-2 !text-[#DC2626] hover:!text-[#EF4444]">Riwayat</a>
        </nav>

        <!-- Main Content -->
        <main class="max-w-4xl mx-auto px-4 py-8 sm:px-6 sm:py-10">

            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Riwayat Perawatan Kendaraan</h1>
                <p class="text-xs text-slate-500">Daftar seluruh catatan servis, penggantian sparepart, dan transaksi
                    yang pernah Anda lakukan.</p>
            </div>

            <!-- List Riwayat -->
            <div class="space-y-4">
                @forelse ($workOrders as $workOrder)
                    @php
                        $statusStyle = match ($workOrder->status) {
                            'completed' => 'bg-green-50 text-green-700 border-green-200',
                            'in_progress' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'waiting' => 'bg-amber-50 text-amber-700 border-amber-500/20',
                            default => 'bg-gray-500/10 text-slate-500 border-gray-500/20',
                        };
                        $historyCode = $workOrder->entry_type === 'sale'
                            ? $workOrder->invoice_number
                            : $workOrder->work_order_number;
                    @endphp
                    <a href="{{ route('user.riwayat.detail', ['tenant' => $workOrder->tenant_id, 'code' => $historyCode]) }}"
                        class="group block rounded-2xl bg-white border border-slate-200 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-amber-500/60 hover:bg-[#141d2e] hover:shadow-blue-950/30 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 focus:ring-offset-[#0b0f19]">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <span class="text-[10px] {{ $statusStyle }} font-semibold px-2.5 py-0.5 rounded-md border">{{ $workOrder->status_label }}</span>
                                    <span class="text-[10px] text-slate-500">{{ \Illuminate\Support\Carbon::parse($workOrder->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y • H:i') }} WIB</span>
                                </div>
                                @if ($workOrder->entry_type === 'sale')
                                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-amber-700">Transaksi Sparepart / Jasa</h3>
                                @else
                                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-amber-700">
                                        {{ $workOrder->vehicle_brand }} {{ $workOrder->vehicle_model }} {{ $workOrder->vehicle_year }}
                                        <span class="text-xs font-normal text-slate-500">({{ $workOrder->license_plate }})</span>
                                    </h3>
                                @endif
                                <p class="text-xs text-slate-500 mt-0.5">{{ $workOrder->tenant_name }} — {{ $workOrder->service_summary ?: ($workOrder->complaint ?? 'Servis kendaraan') }}</p>
                            </div>
                            <div class="text-left md:text-right w-full md:w-auto flex md:flex-col justify-between items-center md:items-end border-t md:border-t-0 pt-3 md:pt-0 border-slate-200">
                                <span class="text-xs font-bold text-amber-700">Rp {{ number_format((float) $workOrder->total, 0, ',', '.') }}</span>
                                <span class="mt-2 text-[10px] text-slate-500">{{ $historyCode }}</span>
                            </div>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-3 text-[11px] font-semibold text-amber-700 transition group-hover:gap-2 group-hover:text-amber-700">
                            <span>Lihat Detail &amp; Struk</span>
                            @if (($workOrder->entry_type === 'sale') && ($workOrder->can_pay ?? false))
                                <span class="rounded-md bg-amber-600 px-2 py-1 text-white">Bayar Sekarang</span>
                            @endif
                            @if (($workOrder->entry_type === 'sale') && ($workOrder->status_label === 'Lunas'))
                                <span class="rounded-md border border-green-200 bg-green-50 px-2 py-1 text-green-700">Lihat Struk</span>
                            @endif
                            <span aria-hidden="true">→</span>
                        </span>
                    </a>
                @empty
                    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center shadow-sm">
                        <p class="text-sm font-medium text-slate-900">Belum ada riwayat servis untuk akun Anda.</p>
                        <p class="text-xs text-slate-500 mt-2">Riwayat akan muncul setelah bengkel menghubungkan data servis dengan akun atau kontak Anda.</p>
                    </div>
                @endforelse
            </div>

        </main>
    </div>

    <!-- Footer -->
    <footer
        class="border-t border-slate-200 py-4 px-6 text-center text-[11px] text-slate-500 flex justify-between max-w-4xl mx-auto w-full mt-12">
        <span>© AMAHAY {{ now()->year }}</span>
        <span>SaaS Manajemen Bengkel & Konsumen Portal</span>
    </footer>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('profile-dropdown');
            dropdown.classList.toggle('hidden');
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