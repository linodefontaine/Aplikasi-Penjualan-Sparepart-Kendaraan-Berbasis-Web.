<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrean Servis - AMAHAY</title>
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

            <!-- Menu Sidebar (Sudah diarahkan ke /owner/mekanik) -->
            <nav class="p-4 space-y-1.5 text-xs">
                <a href="/owner/dashboard" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
                    <span>📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="/owner/antrean" class="flex items-center space-x-3 px-4 py-2.5 bg-blue-50 text-blue-700 rounded-xl font-medium shadow-sm border border-blue-200">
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
            </nav>
        </div>

        <div class="p-4 border-t border-slate-200">
            <div class="flex items-center space-x-3 bg-white p-2.5 rounded-xl border border-slate-200">
                <div class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
                <div class="text-xs">
                    <p class="font-bold text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="text-[10px] text-slate-500">{{ auth()->user()->role }}</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Konten Utama Antrean Servis -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">
        
        <!-- Top Navbar -->
        <header class="min-h-16 h-auto bg-white border-b border-slate-200 shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <div class="min-w-0">
                <h1 class="text-xs font-bold text-slate-900 tracking-wide uppercase">Manajemen Antrean Servis</h1>
                <p class="text-[10px] text-slate-500">Pantau status pengerjaan motor, alokasi mekanik, dan kasir per waktu selesai.</p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                <input type="text" placeholder="Cari Plat, Pemilik, atau Motor..." class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2 sm:py-1.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 sm:w-64">
                <button class="whitespace-nowrap bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow transition">
                    + Tambah Servis Baru
                </button>
            </div>
        </header>

        <nav aria-label="Navigasi tenant" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-3 text-xs text-slate-500">
            <a href="{{ route('owner.home') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.home') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Dashboard</a>
            <a href="{{ route('owner.antrean') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.antrean') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Antrean</a>
            <a href="{{ route('owner.kasir') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.kasir') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Kasir</a>
            <a href="{{ route('owner.stok') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.stok') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Stok</a>
            <a href="{{ route('owner.mekanik') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.mekanik') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Pelanggan & Mekanik</a>
            <a href="{{ route('owner.pengingat') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('owner.pengingat') ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'hover:bg-slate-50 hover:text-slate-900' }}">Pengingat</a>
            <a href="{{ route('user.menu') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-slate-50 hover:text-slate-900">Akun Utama</a>
        </nav>

        <!-- Area Konten Kanban 3 Kolom -->
        <div class="min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1 flex flex-col">
            @if (session('success'))
                <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
            @endif
            @error('status')
                <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $message }}</p>
            @enderror
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white border border-slate-200 p-4 rounded-2xl shadow text-xs">
                <div class="flex items-center justify-between px-2">
                    <span class="text-slate-500 font-medium">Menunggu Diproses</span>
                    <span class="bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['waiting'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between px-2 border-x border-slate-200">
                    <span class="text-slate-500 font-medium">Sedang Dikerjakan</span>
                    <span class="bg-blue-50 text-blue-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['in_progress'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between px-2">
                    <span class="text-slate-500 font-medium">Selesai (Menunggu Bayar)</span>
                    <span class="bg-green-50 text-green-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['completed'] ?? 0 }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 flex-1">
                
                <!-- KOLOM 1 -->
                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h3 class="text-xs font-bold text-amber-700 uppercase tracking-wider">1. Menunggu Diproses</h3>
                        <span class="text-xs bg-amber-50 text-amber-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['waiting'] ?? 0 }}</span>
                    </div>

                    <div class="space-y-3 flex-1">
                        @forelse ($ordersByStatus['waiting'] as $order)
                        <div class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow">
                            <div class="flex justify-between items-center text-[10px]">
                                <span class="font-mono font-bold text-amber-700">#{{ $order->work_order_number }}</span>
                                <span class="text-slate-500">{{ $order->created_at }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                                <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }}</p>
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-slate-200 text-[11px]">
                                <span class="text-slate-500 block text-[9px]">Keluhan:</span>
                                <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                            </div>
                            @if (in_array(auth()->user()->role, ['Owner', 'Mekanik'], true))
                                <form method="POST" action="{{ route('owner.antrean.status', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="in_progress">
                                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-[10px] font-semibold text-white hover:bg-blue-700">Mulai pengerjaan</button>
                                </form>
                            @endif
                        </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-500">Belum ada antrean servis.</p>
                        @endforelse
                    </div>
                </div>

                <!-- KOLOM 2 -->
                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h3 class="text-xs font-bold text-amber-700 uppercase tracking-wider">2. Sedang Dikerjakan</h3>
                        <span class="text-xs bg-blue-50 text-blue-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['in_progress'] ?? 0 }}</span>
                    </div>

                    <div class="space-y-3 flex-1">
                        @forelse ($ordersByStatus['in_progress'] as $order)
                        <div class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow">
                            <div class="flex justify-between items-center text-[10px]">
                                <span class="font-mono font-bold text-amber-700">#{{ $order->work_order_number }}</span>
                                <span class="text-slate-500">Mulai: {{ $order->created_at }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                                <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }} · {{ $order->mechanic_name ?: 'Mekanik belum ditentukan' }}</p>
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-slate-200 text-[11px]">
                                <span class="text-slate-500 block text-[9px]">Pekerjaan:</span>
                                <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                            </div>
                            @if (in_array(auth()->user()->role, ['Owner', 'Mekanik'], true))
                                <form method="POST" action="{{ route('owner.antrean.status', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="w-full rounded-lg bg-green-600 px-3 py-2 text-[10px] font-semibold text-white hover:bg-green-700">Tandai selesai</button>
                                </form>
                            @endif
                        </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-500">Belum ada servis yang sedang dikerjakan.</p>
                        @endforelse
                    </div>
                </div>

                <!-- KOLOM 3 -->
                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h3 class="text-xs font-bold text-green-700 uppercase tracking-wider">3. Selesai (Menunggu Bayar)</h3>
                        <span class="text-xs bg-green-50 text-green-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['completed'] ?? 0 }}</span>
                    </div>

                    <div class="space-y-3 flex-1">
                        @forelse ($ordersByStatus['completed'] as $order)
                        <div class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow">
                            <div class="flex justify-between items-center text-[10px]">
                                <span class="font-mono font-bold text-amber-700">#{{ $order->work_order_number }}</span>
                                <span class="text-green-700 font-bold">✅ Selesai</span>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                                <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }}</p>
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-slate-200 text-[11px]">
                                <span class="text-slate-500 block text-[9px]">Keluhan:</span>
                                <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                            </div>
                        </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-500">Belum ada servis yang selesai.</p>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>
    </main>

</body>
</html>