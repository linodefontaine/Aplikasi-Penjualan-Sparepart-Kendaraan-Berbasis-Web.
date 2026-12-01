<x-tenant-layout
    title="Pelanggan & Mekanik - AMAHAY"
    headerTitle="Pelanggan & Mekanik"
    headerSubtitle="Kelola SDM & Pelanggan dalam satu panel terpadu."
    x-data="{ tab: 'pelanggan' }"
>
    <x-slot:extraHead>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    </x-slot:extraHead>

    <x-slot:headerActions>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex bg-slate-50 p-1 rounded-xl border border-slate-200 text-xs">
                <button type="button" @click="tab = 'pelanggan'" :class="tab === 'pelanggan' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900'" class="px-3.5 py-1.5 rounded-lg font-medium transition">
                    Database Pelanggan
                </button>
                <button type="button" @click="tab = 'mekanik'" :class="tab === 'mekanik' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900'" class="px-3.5 py-1.5 rounded-lg font-medium transition">
                    Tim Mekanik
                </button>
            </div>

            @if (auth()->user()->role === 'Owner')
                <details class="relative">
                    <summary class="list-none cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow-sm transition">+ Tambah Mekanik</summary>
                    <form method="POST" action="{{ route('owner.mekanik.store') }}" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                        @csrf
                        <h2 class="text-xs font-bold text-slate-900">Data mekanik baru</h2>
                        <input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama lengkap" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="employee_code" value="{{ old('employee_code') }}" maxlength="255" placeholder="Kode karyawan (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="Nomor WhatsApp (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="email" type="email" value="{{ old('email') }}" maxlength="255" placeholder="Email (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="position" value="{{ old('position', 'Mekanik') }}" required maxlength="100" placeholder="Jabatan" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <input name="specialization" value="{{ old('specialization') }}" maxlength="255" placeholder="Spesialisasi (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan mekanik</button>
                    </form>
                </details>
            @endif
        </div>
    </x-slot:headerActions>

    <!-- VIEW 1: DATABASE PELANGGAN -->
    <div x-show="tab === 'pelanggan'" class="space-y-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form method="GET" action="{{ route('owner.mekanik') }}">
                    <input name="search" value="{{ $search }}" type="search" placeholder="Cari nama pelanggan atau plat nomor..." class="bg-white border border-slate-200 rounded-xl px-4 py-2 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-blue-500 w-full sm:w-80">
                </form>
                <span class="text-xs text-slate-500">Total: <strong class="text-slate-900">{{ number_format($customerCount, 0, ',', '.') }} Pelanggan</strong></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Nama Pelanggan</th>
                            <th class="px-6 py-3.5">No. WhatsApp</th>
                            <th class="px-6 py-3.5">Jumlah Kendaraan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-slate-50 transition">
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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Mekanik</p>
                <h2 class="text-2xl font-bold text-slate-900">{{ number_format($mechanicCount, 0, ',', '.') }} Orang</h2>
            </div>
            <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Pekerjaan Selesai</p>
                <h2 class="text-2xl font-bold text-slate-900">{{ number_format($completedWorkOrderCount, 0, ',', '.') }} Motor</h2>
            </div>
            <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Total Jasa</p>
                <h2 class="text-2xl font-bold text-emerald-700">Rp {{ number_format($completedServiceRevenue, 0, ',', '.') }}</h2>
            </div>
            <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Jumlah Pelanggan</p>
                <h2 class="text-2xl font-bold text-slate-900">{{ number_format($customerCount, 0, ',', '.') }}</h2>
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
</x-tenant-layout>
