<x-tenant-layout
    title="Pengingat Servis - AMAHAY"
    headerTitle="Pengingat Servis Pelanggan"
    headerSubtitle="Catat jadwal pengingat untuk ditindaklanjuti; pengiriman WhatsApp belum terintegrasi."
>
    <x-slot:headerActions>
        @if (auth()->user()->role === 'Owner')
            <details class="relative">
                <summary class="list-none cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-xl shadow-sm transition">+ Buat Pengingat Baru</summary>
                <form method="POST" action="{{ route('owner.pengingat.store') }}" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                    @csrf
                    <h2 class="text-xs font-bold text-slate-900">Jadwal pengingat servis</h2>
                    <select name="customer_id" required class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih pelanggan</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <select name="vehicle_id" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Tanpa kendaraan tertentu</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>{{ $vehicle->license_plate }} · {{ $vehicle->customer_name }}</option>
                        @endforeach
                    </select>
                    <input name="due_date" type="date" value="{{ old('due_date') }}" min="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                    <textarea name="message" rows="3" maxlength="2000" placeholder="Catatan untuk pengingat (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">{{ old('message') }}</textarea>
                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan jadwal</button>
                </form>
            </details>
        @endif
    </x-slot:headerActions>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Jatuh Tempo</p>
            <h2 class="text-2xl font-bold text-red-700">{{ number_format($overdueCount, 0, ',', '.') }} Pengingat</h2>
            <p class="text-[11px] text-red-700 font-medium">Belum terkirim dan jatuh tempo</p>
        </div>
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Akan Datang (7 Hari)</p>
            <h2 class="text-2xl font-bold text-amber-700">{{ number_format($upcomingCount, 0, ',', '.') }} Pengingat</h2>
            <p class="text-[11px] text-amber-700 font-medium">Sesuai jadwal yang tersimpan</p>
        </div>
        <div class="bg-white border border-slate-200 p-5 rounded-2xl shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Pesan Terkirim</p>
            <h2 class="text-2xl font-bold text-slate-900">{{ number_format($sentCount, 0, ',', '.') }} Pesan</h2>
            <p class="text-[11px] text-slate-500 font-medium">Tercatat di database bengkel</p>
        </div>
    </div>

    <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Daftar Pengingat Servis</h2>
            <span class="text-xs text-slate-500">{{ $reminders->total() }} data</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @forelse ($reminders as $reminder)
                <article class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $reminder->customer_name }}</h3>
                            <p class="text-[10px] text-slate-500 font-mono">{{ $reminder->customer_phone ?: 'Nomor telepon belum tersedia' }}</p>
                        </div>
                        <span class="{{ $reminder->status === 'pending' && $reminder->due_date <= now()->toDateString() ? 'bg-red-50 text-red-700' : ($reminder->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }} text-[10px] px-2.5 py-1 rounded font-bold">{{ ucfirst($reminder->status) }}</span>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs space-y-1">
                        <span class="text-[10px] text-slate-500 block font-mono">{{ trim(($reminder->vehicle_brand ?? '').' '.($reminder->vehicle_model ?? '')) ?: 'Kendaraan tidak ditentukan' }}{{ $reminder->license_plate ? ' ('.$reminder->license_plate.')' : '' }}</span>
                        <p class="text-slate-900 font-medium">{{ $reminder->message ?: 'Tidak ada catatan pengingat.' }}</p>
                        <span class="text-[10px] text-slate-500 block pt-1">Jatuh tempo: {{ \Illuminate\Support\Carbon::parse($reminder->due_date)->format('d M Y') }}</span>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">Belum ada pengingat servis di bengkel ini.</p>
            @endforelse
        </div>
        <div>{{ $reminders->links() }}</div>
    </section>
</x-tenant-layout>
