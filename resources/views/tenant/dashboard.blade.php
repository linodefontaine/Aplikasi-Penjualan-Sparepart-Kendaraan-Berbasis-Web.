<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dasbor Tenant - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex">

    <!-- Sidebar Tenant -->
    <aside class="w-64 bg-white border-r border-slate-200 shadow-sm flex flex-col justify-between hidden md:flex">
        <div>
            <!-- Brand / Logo -->
            <div class="h-16 flex items-center px-6 border-b border-slate-200 space-x-3">
                <div class="w-7 h-7 bg-blue-600 rounded-lg flex items-center justify-center shadow-md">
                    <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <div>
                    <span class="text-sm font-bold tracking-wider text-slate-900 block">AMAHAY</span>
                    <span class="text-[10px] text-slate-500 block">Bengkel & POS System</span>
                </div>
            </div>

            <!-- Menu Sidebar -->
            <nav class="p-4 space-y-1.5 text-xs">
                <a href="/owner/dashboard" class="flex items-center space-x-3 px-4 py-2.5 bg-blue-50 text-blue-700 rounded-xl font-medium shadow-sm border border-blue-200">
                    <span>📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="/owner/antrean" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>🛠️</span>
                    <span>Antrean Service</span>
                </a>
                <a href="/owner/kasir" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>💰</span>
                    <span>Kasir / POS</span>
                </a>
                <a href="/owner/stok" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>📦</span>
                    <span>Stok Sparepart</span>
                </a>
                <a href="/owner/mekanik" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>👥</span>
                    <span>Pelanggan & Mekanik</span>
                </a>
                <a href="/owner/pengingat" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>🔔</span>
                    <span>Pengingat Service</span>
                </a>
                @if (auth()->user()->role === 'Owner')
                    <a href="{{ route('owner.subscription') }}" class="flex items-center space-x-3 rounded-xl px-4 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-900 {{ request()->routeIs('owner.subscription') ? 'bg-blue-50 text-blue-700 border border-blue-200' : '' }}">
                        <span>🧾</span>
                        <span>Langganan &amp; Tagihan</span>
                    </a>
                @endif
            </nav>
        </div>

        <!-- Profil Owner / Mekanik di Sidebar Bawah & Tombol Logout -->
        <div class="p-4 border-t border-slate-200 space-y-3">
            <div class="flex items-center space-x-3 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="text-xs">
                    <p class="font-bold text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] text-slate-500">{{ auth()->user()->role }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-red-50 hover:bg-red-50 text-red-700 border border-red-200 text-xs font-medium py-2 px-3 rounded-xl transition flex items-center justify-center space-x-2">
                    <span>🚪</span>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Konten Utama Dashboard Tenant -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">
        
        <!-- Top Navbar -->
        <header class="min-h-16 h-auto bg-white border-b border-slate-200 shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <div class="min-w-0">
                <div class="flex items-center space-x-2">
                    <h1 class="text-xs font-bold text-slate-900 tracking-wide">{{ $tenantName }} — Ringkasan Bengkel</h1>
                </div>
                <p class="text-[10px] text-slate-500">Ringkasan berdasarkan data operasional bengkel Anda.</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('user.menu') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-[10px] font-medium text-slate-600 transition hover:border-amber-400 hover:text-slate-900 sm:text-xs">
                    <span aria-hidden="true">←</span>
                    <span>Kembali ke Akun Utama</span>
                </a>
                <div class="text-right hidden sm:block">
                    <p id="dashboard-clock" class="text-xs font-bold text-slate-900">{{ now()->format('H:i:s') }} WIB</p>
                    <p id="dashboard-date" class="text-[10px] text-slate-500">{{ now()->locale('id')->translatedFormat('d M Y') }}</p>
                </div>
            </div>
        </header>

        @if (session('success'))
            <p role="status" class="mx-4 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700 sm:mx-6 lg:mx-8">
                {{ session('success') }}
            </p>
        @endif

        <nav aria-label="Navigasi tenant" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-3 text-xs text-slate-500">
            <a href="{{ route('owner.home') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.home') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Dashboard</a>
            <a href="{{ route('owner.antrean') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.antrean') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Antrean</a>
            <a href="{{ route('owner.kasir') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.kasir') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Kasir</a>
            <a href="{{ route('owner.stok') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.stok') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Stok</a>
            <a href="{{ route('owner.mekanik') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.mekanik') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Pelanggan & Mekanik</a>
            <a href="{{ route('owner.pengingat') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.pengingat') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Pengingat</a>
            @if (auth()->user()->role === 'Owner')
                <a href="{{ route('owner.subscription') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.subscription') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Langganan &amp; Tagihan</a>
            @endif
            <a href="{{ route('user.menu') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Akun Utama</a>
        </nav>

        <!-- Area Konten Dashboard -->
        <div class="min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">
            
            <!-- 4 Kartu Metrik Utama Atas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm relative">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Pendapatan Hari Ini</p>
                    <h3 class="text-xl font-bold text-slate-900 mt-1">Rp {{ number_format($revenueToday, 0, ',', '.') }}</h3>
                    <p class="text-[10px] text-slate-500 font-medium mt-1">Penjualan selesai hari ini</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm relative">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Unit Servis</p>
                    <h3 class="text-xl font-bold text-slate-900 mt-1">{{ $workOrdersToday }} Unit</h3>
                    <p class="text-[10px] text-amber-700 font-medium mt-1">🔧 {{ $activeWorkOrdersCount }} Antrean Aktif</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm relative">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Pengingat Terkirim</p>
                    <h3 class="text-xl font-bold text-slate-900 mt-1">{{ $remindersSentToday }}</h3>
                    <p class="text-[10px] text-amber-700 font-medium mt-1">{{ $pendingRemindersCount }} Perlu Tindakan</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow-sm relative">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Stok Sparepart Kritis</p>
                    <h3 class="text-xl font-bold text-red-700 mt-1">{{ $criticalParts->count() }} Item</h3>
                    <p class="text-[10px] text-red-700 font-medium mt-1">🚨 Di bawah stok minimum</p>
                </div>
            </div>

            <!-- Grid Tengah: Grafik & Widget Samping -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Grafik Pendapatan (2 Kolom) - Tinggi disesuaikan agar tidak terpotong -->
                <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Grafik Pendapatan & Volume Servis Pekan Ini</h3>
                            <p class="text-[10px] text-slate-500">Pendapatan dari transaksi selesai per hari</p>
                        </div>
                        <span class="text-[10px] bg-slate-50 text-slate-600 px-3 py-1 rounded-lg border border-slate-200">7 Hari Terakhir</span>
                    </div>

                    <div class="min-h-60 bg-slate-50 rounded-xl border border-slate-200 p-4">
                        @php
                            $maxRevenue = max(1, $weeklyActivity->max('revenue'));
                        @endphp
                        <div class="flex h-48 items-end justify-around gap-2">
                            @foreach ($weeklyActivity as $day)
                                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                                    <span class="text-[9px] text-slate-500">Rp {{ number_format($day['revenue'], 0, ',', '.') }}</span>
                                    <div class="w-full max-w-10 rounded-t bg-blue-600"
                                        style="height: {{ $day['revenue'] > 0 ? max(4, ($day['revenue'] / $maxRevenue) * 100) : 2 }}%"></div>
                                    <span class="text-[9px] text-slate-500">{{ $day['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if ($weeklyActivity->sum('revenue') === 0.0 && $weeklyActivity->sum('work_orders') === 0)
                            <p class="mt-4 text-center text-[10px] text-slate-500">Belum ada transaksi atau servis dalam 7 hari terakhir.</p>
                        @endif
                    </div>
                </div>

                <!-- Widget Samping Kanan: Pengingat Servis Otomatis -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">Pengingat Servis Otomatis</h4>
                            <p class="text-[9px] text-slate-500">Jadwal ganti oli/sparepart berkala</p>
                        </div>
                        <span class="text-[9px] bg-blue-50 text-blue-700 px-2 py-0.5 rounded font-bold">{{ $pendingRemindersCount }} Perlu Tindakan</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        @forelse ($pendingReminders as $reminder)
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                                <div class="flex justify-between items-start gap-3">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $reminder->customer_name ?? 'Pelanggan' }}{{ $reminder->vehicle_brand ? ' ('.$reminder->vehicle_brand.' '.$reminder->vehicle_model.')' : '' }}</p>
                                        <p class="text-[10px] text-slate-500">Jatuh tempo: {{ \Illuminate\Support\Carbon::parse($reminder->due_date)->translatedFormat('d M Y') }}</p>
                                        @if ($reminder->message)
                                            <p class="mt-1 text-[10px] text-slate-500">{{ $reminder->message }}</p>
                                        @endif
                                    </div>
                                    <span class="text-[9px] bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded">Tertunda</span>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-[10px] text-slate-500">Belum ada pengingat servis yang perlu ditindaklanjuti.</p>
                        @endforelse
                    </div>
                </div>

            </div>

            <!-- Bagian Bawah: Status Bay & Antrean Servis Aktif & Stok Kritis -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Tabel Antrean Aktif (2 Kolom) -->
                <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold text-slate-900">Status Bay & Antrean Servis Aktif</h3>
                            <p class="text-[10px] text-slate-500">Daftar kendaraan yang sedang berada dalam penanganan atau antrean</p>
                        </div>
                        <button class="text-xs text-amber-700 hover:underline">Refresh Status</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="text-slate-500 uppercase text-[9px] tracking-wider border-b border-slate-200 pb-2">
                                <tr>
                                    <th class="pb-3">No. Antrean</th>
                                    <th class="pb-3">Pelanggan / Kendaraan</th>
                                    <th class="pb-3">Jenis Pekerjaan</th>
                                    <th class="pb-3">Mekanik</th>
                                    <th class="pb-3">Status</th>
                                    <th class="pb-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse ($activeWorkOrders as $workOrder)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-3 font-mono font-bold text-amber-700">{{ $workOrder->work_order_number }}</td>
                                        <td class="py-3">
                                            <p class="font-bold text-slate-900">{{ $workOrder->customer_name }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $workOrder->license_plate }} • {{ $workOrder->vehicle_brand }} {{ $workOrder->vehicle_model }}</p>
                                        </td>
                                        <td class="py-3 text-slate-600">{{ $workOrder->complaint ?: 'Belum dicatat' }}</td>
                                        <td class="py-3 text-slate-600">{{ $workOrder->mechanic_name ?: 'Belum ditentukan' }}</td>
                                        <td class="py-3">
                                            <span class="{{ $workOrder->status === 'waiting' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700' }} px-2 py-0.5 rounded text-[10px] font-bold">
                                                {{ $workOrder->status === 'waiting' ? 'MENUNGGU' : 'DIKERJAKAN' }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-right text-slate-500">—</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-xs text-slate-500">
                                            Belum ada antrean atau servis yang sedang berjalan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Widget Samping: Stok Sparepart Kritis -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">Stok Sparepart Kritis</h4>
                            <p class="text-[9px] text-slate-500">Item di bawah batas minimum</p>
                        </div>
                        <span class="text-[9px] bg-red-50 text-red-700 px-2 py-0.5 rounded font-bold">{{ $criticalParts->count() }} Item</span>
                    </div>

                    <div class="space-y-3 text-xs">
                        @forelse ($criticalParts as $part)
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900">{{ $part->name }}</p>
                                    <p class="text-[10px] text-red-700 font-medium">
                                        Stok: <strong class="text-slate-900">{{ $part->stock }} {{ $part->unit }}</strong>
                                        (Min: {{ $part->minimum_stock }})
                                    </p>
                                </div>
                                <a href="{{ route('owner.stok') }}" class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold px-3 py-1.5 rounded-lg shadow">Kelola Stok</a>
                            </div>
                        @empty
                            <p class="py-4 text-center text-[10px] text-slate-500">Tidak ada sparepart yang berada di bawah stok minimum.</p>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>
    </main>

    <script>
        const dashboardClock = document.getElementById('dashboard-clock');
        const dashboardDate = document.getElementById('dashboard-date');
        const jakartaTimeFormatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        });
        const jakartaDateFormatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });

        function updateDashboardClock() {
            const currentTime = new Date();

            dashboardClock.textContent = `${jakartaTimeFormatter.format(currentTime)} WIB`;
            dashboardDate.textContent = jakartaDateFormatter.format(currentTime);
        }

        updateDashboardClock();
        window.setInterval(updateDashboardClock, 1000);
    </script>
</body>
</html>