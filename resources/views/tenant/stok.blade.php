<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok & Inventaris - AMAHAY</title>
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

            <!-- Menu Sidebar (Sudah diperbaiki ke /owner/mekanik) -->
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
                <a href="/owner/stok" class="flex items-center space-x-3 px-4 py-2.5 bg-blue-50 text-blue-700 rounded-xl font-medium shadow-sm border border-blue-200">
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

    <!-- Konten Utama Stok & Inventaris -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">
        
        <!-- Top Navbar -->
        <header class="min-h-16 h-auto bg-white border-b border-slate-200 shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <div class="min-w-0">
                <h1 class="text-xs font-bold text-slate-900 tracking-wide uppercase">Stok & Inventaris Sparepart</h1>
                <p class="text-[10px] text-slate-500">Monitoring ketersediaan suku cadang, lokasi rak penyimpanan, dan status kritis gudang.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                <button type="button" onclick="window.print()" class="bg-slate-50 hover:bg-slate-50 text-slate-900 text-xs font-medium px-4 py-2 rounded-xl border border-slate-200 transition">
                    Cetak Stok (PDF)
                </button>
                @if (auth()->user()->role === 'Owner')
                    <details class="relative">
                        <summary class="list-none cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow transition">
                            + Tambah Barang Baru
                        </summary>
                        <form method="POST" action="{{ route('owner.stok.store') }}" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                            @csrf
                            <h2 class="text-xs font-bold text-slate-900">Tambah sparepart</h2>
                            <input name="sku" value="{{ old('sku') }}" required maxlength="255" placeholder="Kode SKU" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama sparepart" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            <div class="grid grid-cols-2 gap-2">
                                <input name="stock" type="number" value="{{ old('stock', 0) }}" min="0" required placeholder="Stok awal" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                                <input name="purchase_price" type="number" value="{{ old('purchase_price') }}" min="0" step="0.01" placeholder="Harga beli" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input name="price" type="number" value="{{ old('price') }}" min="0" step="0.01" required placeholder="Harga jual" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                                <input name="category" value="{{ old('category') }}" maxlength="255" placeholder="Kategori" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <input name="unit" value="{{ old('unit', 'pcs') }}" maxlength="50" required placeholder="Satuan" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                                <input name="minimum_stock" type="number" value="{{ old('minimum_stock', 0) }}" min="0" required placeholder="Batas stok minimum" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            <div>
                                <input name="location" value="{{ old('location') }}" maxlength="255" placeholder="Lokasi rak" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                            </div>
                            @if ($errors->any())
                                <p class="text-xs text-red-700">{{ $errors->first() }}</p>
                            @endif
                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan sparepart</button>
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

        <!-- Area Konten Stok -->
        <div class="min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1">
            @if (session('success'))
                <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
            @endif
            
            <!-- 4 Kartu Ringkasan Metrik Atas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Item SKU</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalParts, 0, ',', '.') }}</h3>
                    <p class="text-[10px] text-amber-700 font-medium mt-1">📦 Terdaftar di sistem</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Stok Menipis</p>
                    <h3 class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($lowStockCount, 0, ',', '.') }} Item</h3>
                    <p class="text-[10px] text-amber-700 font-medium mt-1">⚠️ Perlu restock segera</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Stok Habis</p>
                    <h3 class="text-2xl font-bold text-red-700 mt-1">{{ number_format($outOfStockCount, 0, ',', '.') }} Item</h3>
                    <p class="text-[10px] text-red-700 font-medium mt-1">🚨 Kosong di gudang</p>
                </div>
                <div class="bg-white border border-slate-200 p-4 rounded-2xl shadow">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Estimasi Nilai Aset</p>
                    <h3 class="text-xl font-bold text-green-700 mt-1">Rp {{ number_format($stockValue, 0, ',', '.') }}</h3>
                    <p class="text-[10px] text-slate-500 font-medium mt-1">💰 Total valuasi gudang</p>
                </div>
            </div>

            <!-- Tabel Data Stok Lengkap -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <form method="GET" action="{{ route('owner.stok') }}">
                            <input name="search" value="{{ $search }}" type="search" placeholder="Cari nama atau kode SKU..." class="bg-white border border-slate-200 rounded-xl px-4 py-1.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 w-64">
                        </form>
                    </div>
                    <div class="flex items-center space-x-2 text-xs">
                        <span class="bg-blue-50 text-blue-700 px-3 py-1 rounded-lg border border-blue-200 font-medium">Semua ({{ number_format($totalParts, 0, ',', '.') }})</span>
                        <span class="bg-slate-50 text-slate-500 px-3 py-1 rounded-lg border border-slate-200">Stok Kritis ({{ number_format($lowStockCount + $outOfStockCount, 0, ',', '.') }})</span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-white text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 rounded-l-lg">No. SKU</th>
                                <th class="px-4 py-3">Nama Suku Cadang</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Rak / Lokasi</th>
                                <th class="px-4 py-3">Harga Beli</th>
                                <th class="px-4 py-3">Harga Jual</th>
                                <th class="px-4 py-3">Sisa Stok</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 rounded-r-lg text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($parts as $part)
                                @php
                                    $outOfStock = $part->stock <= 0;
                                    $lowStock = !$outOfStock && $part->stock <= $part->minimum_stock;
                                @endphp
                                <tr class="hover:bg-white transition">
                                    <td class="px-4 py-3 font-mono font-bold text-amber-700">{{ $part->sku }}</td>
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ $part->name }}</td>
                                    <td class="px-4 py-3 text-slate-500">{{ $part->category ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $part->location ?: '-' }}</td>
                                    <td class="px-4 py-3 font-mono">Rp {{ number_format($part->purchase_price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 font-mono">Rp {{ number_format($part->price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 font-bold {{ $outOfStock ? 'text-red-700' : ($lowStock ? 'text-amber-700' : 'text-slate-900') }}">{{ number_format($part->stock, 0, ',', '.') }} {{ $part->unit }}</td>
                                    <td class="px-4 py-3">
                                        <span class="{{ $outOfStock ? 'bg-red-50 text-red-700' : ($lowStock ? 'bg-amber-50 text-amber-700' : 'bg-green-50 text-green-700') }} px-2.5 py-1 rounded-md text-[10px] font-bold">
                                            {{ $outOfStock ? 'Habis' : ($lowStock ? 'Menipis' : 'Aman') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if (auth()->user()->role === 'Owner')
                                            <details class="inline-block text-left">
                                                <summary class="cursor-pointer rounded-lg border border-slate-200 px-3 py-1.5 text-[10px] text-slate-600 hover:bg-slate-50">Atur stok</summary>
                                                <form method="POST" action="{{ route('owner.stok.adjust', $part->id) }}" class="absolute z-20 mt-2 grid w-64 gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="text-[10px] text-slate-600" for="adjustment-{{ $part->id }}">Perubahan stok (+ masuk, - keluar)</label>
                                                    <input id="adjustment-{{ $part->id }}" name="adjustment" type="number" step="1" min="-100000" max="100000" required class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900">
                                                    <input name="notes" maxlength="1000" placeholder="Catatan (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                                                    @error('adjustment')
                                                        <p class="text-xs text-red-700">{{ $message }}</p>
                                                    @enderror
                                                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan perubahan</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-slate-500">
                                        {{ $search !== '' ? 'Sparepart tidak ditemukan.' : 'Belum ada data sparepart di bengkel ini.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $parts->links() }}</div>

            </div>

        </div>
    </main>

</body>
</html>