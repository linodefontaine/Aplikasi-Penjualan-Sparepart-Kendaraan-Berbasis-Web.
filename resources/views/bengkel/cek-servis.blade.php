<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Servis - AMAHAY</title>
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
                <span class="text-sm font-bold text-slate-900 hidden md:inline">Status Pengerjaan Servis</span>
            </div>

            <!-- User Profile dengan Dropdown Klik -->
            <div class="relative">
                <!-- Tombol Profile -->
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

                <!-- Kotak Menu Dropdown -->
                <div id="profile-dropdown"
                    class="absolute right-0 mt-2 w-56 rounded-2xl border border-[#E4E4E7] bg-white py-2 text-sm text-[#18181B] shadow-lg hidden z-50">
                    <div class="px-4 py-2 border-b border-slate-200">
                        <p class="font-bold text-[#18181B]">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-[#71717A]">{{ auth()->user()->phone ?: auth()->user()->email }}</p>
                    </div>
                    <a href="{{ route('user.profil.edit') }}"
                        class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">⚙️ Edit
                        Profil & Motor</a>
                    <a href="{{ route('user.riwayat') }}"
                        class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">📜 Riwayat
                        Servis Saya</a>
                    <div class="border-t border-slate-200 my-1"></div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="block w-full text-left px-4 py-2 text-red-700 hover:bg-red-50 transition font-medium">🚪 Keluar
                            (Logout)</button>
                    </form>
                </div>
            </div>
        </header>

        <nav aria-label="Navigasi konsumen" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 px-4 py-2 text-xs text-slate-500">
            <a href="{{ route('user.menu') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Cari Bengkel</a>
            <a href="{{ route('user.cek.servis') }}" class="shrink-0 rounded-lg bg-white px-3 py-2 !text-[#DC2626] hover:!text-[#EF4444]">Cek Status</a>
            <a href="{{ route('user.promo') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Promo</a>
            <a href="{{ route('user.riwayat') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Riwayat</a>
        </nav>

        <!-- Main Content -->
        <main class="max-w-4xl mx-auto px-4 py-8 sm:px-6 sm:py-10">

            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Lacak Status Servis Motor Anda</h1>
                <p class="text-xs text-slate-500">Masukkan nomor plat nomor atau kode booking untuk melihat progres
                    real-time dari bengkel.</p>
            </div>

            <!-- Search / Tracking Box -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-8">
                <form method="GET" action="{{ route('user.cek.servis') }}" class="flex flex-col md:flex-row gap-3">
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Masukkan Plat Nomor atau Kode Booking..."
                        class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500">
                    <button type="submit"
                        class="bg-amber-600 hover:bg-amber-700 text-white px-6 py-3 rounded-xl text-xs font-medium transition shadow-md shadow-blue-600/30 whitespace-nowrap">
                        Lacak Status 🔍
                    </button>
                </form>
            </div>

            @forelse ($workOrders as $workOrder)
                @php
                    $statusStyle = match ($workOrder->status) {
                        'waiting' => 'bg-amber-50 text-amber-700 border-amber-500/20',
                        'in_progress' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'completed' => 'bg-green-50 text-green-700 border-green-200',
                        default => 'bg-gray-500/10 text-slate-500 border-gray-500/20',
                    };
                @endphp
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-6 mb-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-200 pb-5 gap-3">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-[10px] bg-amber-50 text-amber-700 font-semibold px-2.5 py-0.5 rounded-md border border-amber-500/20">#{{ $workOrder->work_order_number }}</span>
                                <span class="text-[10px] bg-slate-50 text-slate-600 px-2 py-0.5 rounded">{{ $workOrder->tenant_name }}</span>
                            </div>
                            <h2 class="text-lg font-bold text-slate-900">
                                {{ $workOrder->vehicle_brand }} {{ $workOrder->vehicle_model }} {{ $workOrder->vehicle_year }}
                                <span class="text-xs font-normal text-slate-500">({{ $workOrder->license_plate }})</span>
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $workOrder->service_summary ?: $workOrder->complaint ?: 'Servis kendaraan' }}</p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-xs {{ $statusStyle }} font-semibold px-3 py-1.5 rounded-xl border inline-block">
                                {{ $workOrder->status_label }}
                            </span>
                            @if ($workOrder->estimated_completion_at)
                                <p class="text-[11px] text-slate-500 mt-1">Estimasi Selesai:
                                    <span class="text-slate-900 font-medium">{{ \Illuminate\Support\Carbon::parse($workOrder->estimated_completion_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold text-slate-500 mb-4 uppercase tracking-wider">Tahapan Pengerjaan</h3>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="bg-white border border-amber-500/50 p-3 rounded-xl flex flex-col items-center">
                                <div class="w-6 h-6 rounded-full bg-amber-600 text-white flex items-center justify-center font-bold text-[10px] mb-1">✓</div>
                                <span class="text-slate-900 font-medium text-[11px]">Terdaftar</span>
                                <span class="text-[9px] text-slate-500 mt-0.5">{{ \Illuminate\Support\Carbon::parse($workOrder->created_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>
                            </div>
                            <div class="{{ $workOrder->status === 'in_progress' ? 'bg-amber-600/10 border-amber-500 shadow-sm shadow-blue-500/10' : 'bg-white border-slate-200' }} border p-3 rounded-xl flex flex-col items-center">
                                <div class="w-6 h-6 rounded-full {{ $workOrder->status === 'in_progress' ? 'bg-blue-500 text-white' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center font-bold text-[10px] mb-1">2</div>
                                <span class="{{ $workOrder->status === 'in_progress' ? 'text-amber-700 font-bold' : 'text-slate-500' }} text-[11px]">Pengerjaan</span>
                                <span class="text-[9px] text-slate-500 mt-0.5">{{ $workOrder->status === 'in_progress' ? 'Sedang Proses' : 'Status servis' }}</span>
                            </div>
                            <div class="{{ $workOrder->status === 'completed' ? 'bg-green-600/10 border-green-500' : 'bg-white border-slate-200 opacity-60' }} border p-3 rounded-xl flex flex-col items-center">
                                <div class="w-6 h-6 rounded-full {{ $workOrder->status === 'completed' ? 'bg-green-600 text-white' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center font-bold text-[10px] mb-1">3</div>
                                <span class="text-slate-500 text-[11px]">Selesai</span>
                                <span class="text-[9px] text-slate-500 mt-0.5">{{ $workOrder->status === 'completed' ? 'Servis selesai' : 'Menunggu' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-white border border-slate-200 rounded-xl p-4 flex items-center space-x-3">
                            <div class="w-10 h-10 bg-slate-50 border border-slate-200 rounded-full flex items-center justify-center text-base">👨‍🔧</div>
                            <div>
                                <p class="text-[10px] text-slate-500">Mekanik Penanggung Jawab</p>
                                <p class="text-xs font-bold text-slate-900">{{ $workOrder->mechanic_name ?: 'Belum ditentukan' }}</p>
                            </div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl p-4 flex justify-between items-center">
                            <div>
                                <p class="text-[10px] text-slate-500">Total Biaya Servis</p>
                                <p class="text-sm font-bold text-amber-700">Rp {{ number_format((float) $workOrder->total, 0, ',', '.') }}</p>
                            </div>
                            <span class="text-[10px] bg-slate-100 text-slate-600 px-2.5 py-1 rounded font-medium">{{ $workOrder->status_label }}</span>
                        </div>
                    </div>

                    @if ($workOrder->unpaid_payments->isNotEmpty())
                        <div class="space-y-2 border-t border-slate-200 pt-4">
                            <p class="text-xs font-semibold text-amber-700">Tagihan belum dibayar</p>
                            @foreach ($workOrder->unpaid_payments as $payment)
                                <a href="{{ route('user.bengkel.pembayaran', ['id' => $payment->tenant_id, 'invoice' => $payment->invoice_number]) }}" class="flex items-center justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-50 px-4 py-3 text-xs transition hover:bg-amber-50">
                                    <span class="font-mono text-amber-700">{{ $payment->invoice_number }}</span>
                                    <span>Rp {{ number_format($payment->total, 0, ',', '.') }}</span>
                                    <span class="font-semibold text-amber-700">Bayar Sekarang</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center shadow-sm">
                    <p class="text-sm font-medium text-slate-900">
                        {{ $search !== '' ? 'Tidak ditemukan servis yang sesuai dengan pencarian Anda.' : 'Belum ada servis aktif yang terhubung ke akun Anda.' }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2">Pastikan data kontak akun Anda sudah terdaftar pada bengkel.</p>
                </div>
            @endforelse

        </main>
    </div>

    <!-- Footer -->
    <footer
        class="border-t border-slate-200 py-4 px-6 text-center text-[11px] text-slate-500 flex justify-between max-w-4xl mx-auto w-full mt-10">
        <span>© AMAHAY {{ now()->year }}</span>
        <span>SaaS Manajemen Bengkel & Konsumen Portal</span>
    </footer>

    <!-- Script untuk Toggle Dropdown Klik -->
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