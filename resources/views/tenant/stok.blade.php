<x-tenant-layout
    title="Stok & Inventaris - AMAHAY"
    headerTitle="Stok & Inventaris Sparepart"
    headerSubtitle="Monitoring ketersediaan suku cadang, lokasi rak penyimpanan, dan status kritis gudang."
>
    <x-slot:headerActions>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="bg-slate-50 hover:bg-slate-100 text-slate-900 text-xs font-medium px-4 py-2 rounded-xl border border-slate-200 transition">
                Cetak Stok (PDF)
            </button>
            @if (auth()->user()->role === 'Owner')
                <details class="relative">
                    <summary class="list-none cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow-sm transition">
                        + Tambah Barang Baru
                    </summary>
                    <form method="POST" action="{{ route('owner.stok.store') }}" enctype="multipart/form-data" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                        @csrf
                        <h2 class="text-xs font-bold text-slate-900">Tambah sparepart</h2>
                        <input name="sku" value="{{ old('sku') }}" required maxlength="255" placeholder="Kode SKU" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama sparepart" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <div class="grid grid-cols-2 gap-2">
                            <input name="stock" type="number" value="{{ old('stock', 0) }}" min="0" required placeholder="Stok awal" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            <input name="purchase_price" type="number" value="{{ old('purchase_price') }}" min="0" step="0.01" placeholder="Harga beli" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="price" type="number" value="{{ old('price') }}" min="0" step="0.01" required placeholder="Harga jual" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            <input name="category" value="{{ old('category') }}" maxlength="255" placeholder="Kategori" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input name="unit" value="{{ old('unit', 'pcs') }}" maxlength="50" required placeholder="Satuan" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            <input name="minimum_stock" type="number" value="{{ old('minimum_stock', 0) }}" min="0" required placeholder="Batas stok minimum" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <input name="location" value="{{ old('location') }}" maxlength="255" placeholder="Lokasi rak" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        </div>
                        <label class="grid gap-1 text-[10px] text-slate-600">
                            <span>Foto produk (maksimal 2 MB)</span>
                            <input type="file" name="image" accept="image/*" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                        </label>
                        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan sparepart</button>
                    </form>
                </details>
            @endif
        </div>
    </x-slot:headerActions>

    <!-- 4 Kartu Ringkasan Metrik Atas -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Item SKU</p>
            <h2 class="text-2xl font-bold text-slate-900">{{ number_format($totalParts, 0, ',', '.') }}</h2>
            <p class="text-[11px] text-blue-700 font-medium">📦 Terdaftar di sistem</p>
        </div>
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Stok Menipis</p>
            <h2 class="text-2xl font-bold text-amber-700">{{ number_format($lowStockCount, 0, ',', '.') }} Item</h2>
            <p class="text-[11px] text-amber-700 font-medium">⚠️ Perlu restock segera</p>
        </div>
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Stok Habis</p>
            <h2 class="text-2xl font-bold text-red-700">{{ number_format($outOfStockCount, 0, ',', '.') }} Item</h2>
            <p class="text-[11px] text-red-700 font-medium">🚨 Kosong di gudang</p>
        </div>
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Estimasi Nilai Aset</p>
            <h2 class="text-2xl font-bold text-emerald-700">Rp {{ number_format($stockValue, 0, ',', '.') }}</h2>
            <p class="text-[11px] text-slate-500 font-medium">💰 Total valuasi gudang</p>
        </div>
    </div>

    <!-- Tabel Data Stok Lengkap -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('owner.stok') }}">
                <input name="search" value="{{ $search }}" type="search" placeholder="Cari nama atau kode SKU..." class="bg-white border border-slate-200 rounded-xl px-4 py-1.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-blue-500 w-full sm:w-64">
            </form>
            <div class="flex items-center space-x-2 text-xs">
                <span class="bg-blue-50 text-blue-700 px-3 py-1 rounded-lg border border-blue-200 font-medium">Semua ({{ number_format($totalParts, 0, ',', '.') }})</span>
                <span class="bg-slate-50 text-slate-500 px-3 py-1 rounded-lg border border-slate-200">Stok Kritis ({{ number_format($lowStockCount + $outOfStockCount, 0, ',', '.') }})</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">No. SKU</th>
                        <th class="px-4 py-3">Foto</th>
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
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 font-mono font-bold text-blue-700">{{ $part->sku }}</td>
                            <td class="px-4 py-3">
                                <img src="{{ $part->imageUrl ?: asset('images/automotive-fallback.svg') }}" alt="Foto {{ $part->name }}" class="h-12 w-12 rounded-lg {{ $part->imageUrl ? 'object-cover' : 'bg-zinc-100 object-contain p-2' }}">
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $part->name }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $part->category ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $part->location ?: '-' }}</td>
                            <td class="px-4 py-3 font-mono">Rp {{ number_format($part->purchase_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 font-mono">Rp {{ number_format($part->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 font-bold {{ $outOfStock ? 'text-red-700' : ($lowStock ? 'text-amber-700' : 'text-slate-900') }}">{{ number_format($part->stock, 0, ',', '.') }} {{ $part->unit }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $outOfStock ? 'bg-red-50 text-red-700' : ($lowStock ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }} px-2.5 py-1 rounded-md text-[10px] font-bold">
                                    {{ $outOfStock ? 'Habis' : ($lowStock ? 'Menipis' : 'Aman') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if (auth()->user()->role === 'Owner')
                                    <details class="relative inline-block text-left">
                                        <summary class="cursor-pointer rounded-lg border border-slate-200 px-3 py-1.5 text-[10px] text-slate-600 hover:bg-slate-50">Edit barang</summary>
                                        <form method="POST" action="{{ route('owner.stok.update', $part->id) }}" enctype="multipart/form-data" class="absolute right-8 z-20 mt-2 grid w-72 gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                            @csrf
                                            @method('PUT')
                                            <input name="sku" value="{{ $part->sku }}" required maxlength="255" placeholder="Kode SKU" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            <input name="name" value="{{ $part->name }}" required maxlength="255" placeholder="Nama sparepart" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            <div class="grid grid-cols-2 gap-2">
                                                <input name="purchase_price" type="number" value="{{ $part->purchase_price }}" min="0" step="0.01" placeholder="Harga beli" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                                <input name="price" type="number" value="{{ $part->price }}" min="0" step="0.01" required placeholder="Harga jual" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input name="category" value="{{ $part->category }}" maxlength="255" placeholder="Kategori" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                                <input name="unit" value="{{ $part->unit }}" maxlength="50" required placeholder="Satuan" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input name="minimum_stock" type="number" value="{{ $part->minimum_stock }}" min="0" required placeholder="Batas minimum" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                                <input name="location" value="{{ $part->location }}" maxlength="255" placeholder="Lokasi rak" class="min-w-0 rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            </div>
                                            <label class="grid gap-1 text-[10px] text-slate-600">
                                                <span>Ganti foto (maksimal 2 MB)</span>
                                                <input type="file" name="image" accept="image/*" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900">
                                            </label>
                                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan data</button>
                                        </form>
                                    </details>
                                    <details class="relative inline-block text-left">
                                        <summary class="cursor-pointer rounded-lg border border-slate-200 px-3 py-1.5 text-[10px] text-slate-600 hover:bg-slate-50">Atur stok</summary>
                                        <form method="POST" action="{{ route('owner.stok.adjust', $part->id) }}" class="absolute right-8 z-20 mt-2 grid w-64 gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                                            @csrf
                                            @method('PATCH')
                                            <label class="text-[10px] text-slate-600" for="adjustment-{{ $part->id }}">Perubahan stok (+ masuk, - keluar)</label>
                                            <input id="adjustment-{{ $part->id }}" name="adjustment" type="number" step="1" min="-100000" max="100000" required class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            <input name="notes" maxlength="1000" placeholder="Catatan (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan perubahan</button>
                                        </form>
                                    </details>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-slate-500">
                                {{ $search !== '' ? 'Sparepart tidak ditemukan.' : 'Belum ada data sparepart di bengkel ini.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $parts->links() }}</div>
    </div>
</x-tenant-layout>
