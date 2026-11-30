<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelanggan & Mekanik - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js untuk interaksi ganti tab dengan mudah -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex" x-data="{ tab: 'pelanggan' }">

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
                <a href="/owner/dashboard" class="flex items-center space-x-3 px-4 py-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition">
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
                <a href="/owner/mekanik" class="flex items-center space-x-3 px-4 py-2.5 bg-blue-50 text-blue-700 rounded-xl font-medium shadow-sm border border-blue-200">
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

    <!-- Konten Utama -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">
        
        <!-- Top Navbar dengan Tombol Ganti Halaman / Tab -->
        <header class="min-h-16 h-auto bg-white border-b border-slate-200 shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <div class="min-w-0">
                <h1 class="text-xs font-bold text-slate-900 tracking-wide uppercase" x-text="tab === 'pelanggan' ? 'Pelanggan & Mekanik (Database Pelanggan)' : 'Pelanggan & Mekanik (Tim Mekanik)'"></h1>
                <p class="text-[10px] text-slate-500">Kelola SDM & Pelanggan dalam satu panel terpadu.</p>
            </div>

            <!-- Tombol Switcher Tab (Sesuai Mockup) -->
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-4">
                <div class="flex bg-slate-50 p-1 rounded-xl border border-slate-200 text-xs">
                    <button @click="tab = 'pelanggan'" :class="tab === 'pelanggan' ? 'bg-blue-600 text-slate-900 shadow' : 'text-slate-500 hover:text-slate-900'" class="px-4 py-1.5 rounded-lg font-medium transition">
                        Database Pelanggan
                    </button>
                    <button @click="tab = 'mekanik'" :class="tab === 'mekanik' ? 'bg-blue-600 text-slate-900 shadow' : 'text-slate-500 hover:text-slate-900'" class="px-4 py-1.5 rounded-lg font-medium transition">
                        Tim Mekanik
                    </button>
                </div>

                @if (auth()->user()->role === 'Owner')
                    <details class="relative">
                        <summary class="list-none cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow transition">+ Tambah Mekanik</summary>
                        <form method="POST" action="{{ route('owner.mekanik.store') }}" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                            @csrf
                            <h2 class="text-xs font-bold text-slate-900">Data mekanik baru</h2>
                            <input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama lengkap" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="employee_code" value="{{ old('employee_code') }}" maxlength="255" placeholder="Kode karyawan (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="Nomor WhatsApp (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="email" type="email" value="{{ old('email') }}" maxlength="255" placeholder="Email (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="position" value="{{ old('position', 'Mekanik') }}" required maxlength="100" placeholder="Jabatan" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="specialization" value="{{ old('specialization') }}" maxlength="255" placeholder="Spesialisasi (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            @if ($errors->any())
                                <p class="text-xs text-red-700">{{ $errors->first() }}</p>
                            @endif
                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan mekanik</button>
                        </form>
                    </details>
                @endif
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

        <!-- Area Konten yang Berubah Otomatis Sesuai Tab -->
        <div class="min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1">
            @if (session('success'))
                <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
            @endif
            
            <!-- VIEW 1: DATABASE PELANGGAN -->
            <div x-show="tab === 'pelanggan'" class="space-y-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <form method="GET" action="{{ route('owner.mekanik') }}">
                            <input name="search" value="{{ $search }}" type="search" placeholder="Cari nama pelanggan atau plat nomor..." class="bg-white border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 w-80">
                        </form>
                        <span class="text-xs text-slate-500">Total: <strong class="text-slate-900">{{ number_format($customerCount, 0, ',', '.') }} Pelanggan</strong></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-600">
                            <thead class="bg-white text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                                <tr>
                                    <th class="px-6 py-3.5">Nama Pelanggan</th>
                                    <th class="px-6 py-3.5">No. WhatsApp</th>
                                    <th class="px-6 py-3.5">Kendaraan & Plat</th>
                                    <th class="px-6 py-3.5">Jumlah Kendaraan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse ($customers as $customer)
                                    <tr class="hover:bg-white transition">
                                        <td class="px-6 py-4 font-bold text-slate-900">{{ $customer->name }}</td>
                                        <td class="px-6 py-4 font-mono text-slate-600">{{ $customer->phone ?: '-' }}</td>
                                        <td class="px-6 py-4">{{ $customer->vehicles_count }} kendaraan</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-8 text-center text-slate-500">
                                            {{ $search !== '' ? 'Pelanggan tidak ditemukan.' : 'Belum ada data pelanggan di bengkel ini.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div>{{ $customers->links() }}</div>
                </div>
            </div>

            <!-- VIEW 2: TIM MEKANIK -->
            <div x-show="tab === 'mekanik'" class="space-y-6" style="display: none;">
                <!-- 4 Kartu Metrik Tim Mekanik -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                        <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Mekanik</p>
                        <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($mechanicCount, 0, ',', '.') }} Orang</h3>
                    </div>
                    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                        <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Pekerjaan Selesai</p>
                        <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($completedWorkOrderCount, 0, ',', '.') }} Motor</h3>
                    </div>
                    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                        <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Jasa</p>
                        <h3 class="text-xl font-bold text-green-700 mt-1">Rp {{ number_format($completedServiceRevenue, 0, ',', '.') }}</h3>
                    </div>
                    <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                        <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Jumlah Pelanggan</p>
                        <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($customerCount, 0, ',', '.') }}</h3>
                    </div>
                </div>

                <!-- Kartu Daftar Mekanik -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @forelse ($mechanics as $mechanic)
                        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $mechanic->name }}</h3>
                                    <p class="text-[10px] text-slate-500">{{ $mechanic->position }}</p>
                                </div>
                                <span class="bg-blue-50 text-blue-700 text-[10px] px-2.5 py-1 rounded font-bold">Aktif</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $mechanic->phone ?: 'Nomor telepon belum ditambahkan.' }}</p>
                        </div>
                    @empty
                        <div class="bg-white border border-slate-200 rounded-2xl p-6 text-sm text-slate-500">
                            Belum ada data mekanik aktif di bengkel ini.
                        </div>
                    @endforelse
                </div>
                <div>{{ $mechanics->links() }}</div>
            </div>

        </div>
    </main>

</body>
</html>