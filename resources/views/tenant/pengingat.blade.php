<x-tenant-layout
    title="Pengingat Servis - AMAHAY"
    headerTitle="Pengingat Servis Pelanggan"
    headerSubtitle="Pantau pengingat otomatis dan jadwal servis manual pelanggan bengkel."
>
    <x-slot:headerActions>
        @if (auth()->user()->role === 'Owner')
            <details class="relative">
                <summary class="list-none cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-xs font-medium text-white shadow-sm transition hover:bg-blue-700">+ Tambah Pengingat Manual</summary>
                <form method="POST" action="{{ route('owner.pengingat.store') }}" class="absolute right-0 z-30 mt-2 grid w-80 max-w-[90vw] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl">
                    @csrf
                    <h2 class="text-xs font-bold text-slate-900">Tambah Pengingat Manual</h2>
                    <select name="customer_id" required class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih pelanggan *</option>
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
                    <input name="service_type" type="text" value="{{ old('service_type') }}" maxlength="100" placeholder="Jenis servis berikutnya *" required class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                    <label class="grid gap-1 text-[10px] font-medium text-slate-600">Target tanggal *
                        <input name="next_service_date" type="date" value="{{ old('next_service_date', old('due_date')) }}" min="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                    </label>
                    <label class="grid gap-1 text-[10px] font-medium text-slate-600">Target odometer (km)
                        <input name="next_odometer_target" type="number" value="{{ old('next_odometer_target') }}" min="0" placeholder="Opsional" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                    </label>
                    <details>
                        <summary class="cursor-pointer text-[10px] font-semibold text-slate-600">Catatan servis terakhir (opsional)</summary>
                        <div class="mt-2 grid gap-2">
                            <input name="last_service_date" type="date" value="{{ old('last_service_date') }}" aria-label="Tanggal servis terakhir" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900">
                            <input name="last_odometer" type="number" value="{{ old('last_odometer') }}" min="0" placeholder="Odometer terakhir (km)" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900">
                        </div>
                    </details>
                    <textarea name="notes" rows="3" maxlength="2000" placeholder="Catatan untuk pengingat (opsional)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">{{ old('notes', old('message')) }}</textarea>
                    <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">Simpan Pengingat</button>
                </form>
            </details>
        @endif
    </x-slot:headerActions>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="space-y-2 rounded-2xl border border-red-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Terlewat (Overdue)</p>
            <h2 class="text-2xl font-bold text-red-700">{{ number_format($overdueCount, 0, ',', '.') }} Pengingat</h2>
            <p class="text-[11px] font-medium text-red-700">Tanggal target atau odometer sudah terlampaui</p>
        </div>
        <div class="space-y-2 rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Jatuh Tempo Segera (H-7)</p>
            <h2 class="text-2xl font-bold text-amber-700">{{ number_format($dueSoonCount, 0, ',', '.') }} Pengingat</h2>
            <p class="text-[11px] font-medium text-amber-700">Jatuh tempo dalam tujuh hari ke depan</p>
        </div>
        <div class="space-y-2 rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Terjadwal</p>
            <h2 class="text-2xl font-bold text-emerald-700">{{ number_format($scheduledCount, 0, ',', '.') }} Pengingat</h2>
            <p class="text-[11px] font-medium text-emerald-700">Di luar masa jatuh tempo segera</p>
        </div>
    </div>

    <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Daftar Pengingat Servis</h2>
            <span class="text-xs text-slate-500">{{ $reminders->total() }} data aktif</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @forelse ($reminders as $reminder)
                <article class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $reminder->customer_name }}</h3>
                            <p class="text-[10px] text-slate-500 font-mono">{{ $reminder->customer_phone ?: 'Nomor telepon belum tersedia' }}</p>
                        </div>
                        @php
                            $statusLabel = match ($reminder->status) {
                                'overdue' => 'Terlewat',
                                'due_soon' => 'Jatuh tempo segera',
                                default => 'Terjadwal',
                            };
                            $statusStyle = match ($reminder->status) {
                                'overdue' => 'bg-red-100 text-red-800 ring-red-200',
                                'due_soon' => 'bg-amber-100 text-amber-800 ring-amber-200',
                                default => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                            };
                        @endphp
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 {{ $statusStyle }}">{{ $statusLabel }}</span>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs space-y-1">
                        <span class="text-[10px] text-slate-500 block font-mono">{{ trim(($reminder->vehicle_brand ?? '').' '.($reminder->vehicle_model ?? '')) ?: 'Kendaraan tidak ditentukan' }}{{ $reminder->license_plate ? ' ('.$reminder->license_plate.')' : '' }}</span>
                        <p class="font-semibold text-slate-900">{{ $reminder->service_type }}</p>
                        @if ($reminder->notes || $reminder->message)
                            <p class="text-slate-600">{{ $reminder->notes ?: $reminder->message }}</p>
                        @endif
                        <span class="block pt-1 text-[10px] text-slate-500">Target tanggal: {{ \Illuminate\Support\Carbon::parse($reminder->next_service_date ?? $reminder->due_date)->format('d M Y') }}</span>
                        @if ($reminder->next_odometer_target)
                            <span class="block text-[10px] text-slate-500">Target KM: {{ number_format($reminder->next_odometer_target, 0, ',', '.') }} km</span>
                        @endif
                    </div>
                    <div class="grid grid-cols-1 gap-2">
                        @php
                            $phone = preg_replace('/\D+/', '', (string) $reminder->customer_phone);
                            if (str_starts_with($phone, '0')) {
                                $phone = '62'.substr($phone, 1);
                            }
                            $whatsappMessage = sprintf(
                                'Halo %s, pengingat servis dari %s untuk kendaraan %s: %s. Jadwal %s%s.',
                                $reminder->customer_name,
                                $tenantName,
                                $reminder->license_plate ?: 'Anda',
                                $reminder->service_type,
                                \Illuminate\Support\Carbon::parse($reminder->next_service_date ?? $reminder->due_date)->format('d M Y'),
                                $reminder->next_odometer_target ? ' atau saat odometer mencapai '.number_format($reminder->next_odometer_target, 0, ',', '.').' km' : '',
                            );
                        @endphp
                        @if ($phone !== '')
                            <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode($whatsappMessage) }}" target="_blank" rel="noopener noreferrer"
                               class="rounded-xl bg-green-600 px-3 py-2.5 text-center text-xs font-semibold text-white transition hover:bg-green-700">
                                Kirim Pengingat WhatsApp
                            </a>
                        @else
                            <span class="rounded-xl bg-slate-100 px-3 py-2.5 text-center text-xs font-semibold text-slate-500">Nomor WhatsApp tidak tersedia</span>
                        @endif
                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST" action="{{ route('owner.pengingat.complete', ['reminder' => $reminder->id]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-xl border border-emerald-300 px-3 py-2 text-[10px] font-semibold text-emerald-800 transition hover:bg-emerald-50">Tandai Sudah Servis</button>
                            </form>
                            <a href="{{ route('user.bengkel.detail', ['id' => $tenantId, 'service_id' => $reminder->service_id, 'service_type' => $reminder->service_type]) }}#booking"
                               class="rounded-xl bg-blue-600 px-3 py-2 text-center text-[10px] font-semibold text-white transition hover:bg-blue-700">Buat Booking</a>
                        </div>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">Belum ada pengingat servis di bengkel ini.</p>
            @endforelse
        </div>
        <div>{{ $reminders->links() }}</div>
    </section>
</x-tenant-layout>
