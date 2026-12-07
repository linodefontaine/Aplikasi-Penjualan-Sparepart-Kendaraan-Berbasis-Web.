<x-tenant-layout
    title="Dasbor Tenant - AMAHAY"
    :headerTitle="$tenantName . ' — Ringkasan Bengkel'"
    headerSubtitle="Ringkasan berdasarkan data operasional bengkel Anda."
>
    <!-- 4 Kartu Metrik Utama Atas -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-[#18181B] border border-[#3F3F46] p-6 rounded-2xl text-[#FAFAFA] shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Pendapatan Hari Ini</p>
            <h2 class="text-2xl font-bold text-[#FAFAFA]">Rp {{ number_format($revenueToday, 0, ',', '.') }}</h2>
            <p class="text-[11px] text-[#A1A1AA] font-medium">Penjualan selesai hari ini</p>
        </div>
        <div class="bg-[#18181B] border border-[#3F3F46] p-6 rounded-2xl text-[#FAFAFA] shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Total Unit Servis</p>
            <h2 class="text-2xl font-bold text-[#FAFAFA]">{{ $workOrdersToday }} Unit</h2>
            <p class="text-[11px] text-[#DC2626] font-medium">🔧 {{ $activeWorkOrdersCount }} Antrean Aktif</p>
        </div>
        <div class="bg-[#18181B] border border-[#3F3F46] p-6 rounded-2xl text-[#FAFAFA] shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Pengingat Terkirim</p>
            <h2 class="text-2xl font-bold text-[#FAFAFA]">{{ $remindersSentToday }}</h2>
            <p class="text-[11px] text-[#DC2626] font-medium">{{ $pendingRemindersCount }} Perlu Tindakan</p>
        </div>
        <div class="bg-[#18181B] border border-[#3F3F46] p-6 rounded-2xl text-[#FAFAFA] shadow-sm space-y-2">
            <p class="text-[10px] uppercase font-bold text-[#A1A1AA] tracking-wider">Stok Sparepart Kritis</p>
            <h2 class="text-2xl font-bold text-[#DC2626]">{{ $criticalParts->count() }} Item</h2>
            <p class="text-[11px] text-[#DC2626] font-medium">🚨 Di bawah stok minimum</p>
        </div>
    </div>

    <!-- Grid Tengah: Grafik & Widget Samping -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Grafik Pendapatan (2 Kolom) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Grafik Pendapatan & Volume Servis Pekan Ini</h3>
                    <p class="text-xs text-slate-500">Pendapatan dari transaksi selesai per hari</p>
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
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Pengingat Servis Otomatis</h3>
                    <p class="text-[10px] text-slate-500">Jadwal ganti oli/sparepart berkala</p>
                </div>
                <span class="text-[10px] bg-blue-50 text-blue-700 px-2.5 py-0.5 rounded-full font-bold">{{ $pendingRemindersCount }} Perlu Tindakan</span>
            </div>

            <div class="space-y-3 text-xs">
                @forelse ($pendingReminders as $reminder)
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between items-start gap-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ $reminder->customer_name ?? 'Pelanggan' }}{{ $reminder->vehicle_brand ? ' ('.$reminder->vehicle_brand.' '.$reminder->vehicle_model.')' : '' }}</p>
                                <p class="text-[10px] text-slate-500">{{ $reminder->service_type ?: 'Servis berkala' }} · Jatuh tempo: {{ \Illuminate\Support\Carbon::parse($reminder->next_service_date ?? $reminder->due_date)->translatedFormat('d M Y') }}</p>
                                @if ($reminder->message)
                                    <p class="mt-1 text-[10px] text-slate-500">{{ $reminder->message }}</p>
                                @endif
                            </div>
                            <span class="rounded bg-red-100 px-2 py-0.5 text-[9px] font-semibold text-red-800">{{ $reminder->status === 'overdue' ? 'Terlewat' : 'H-7' }}</span>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-xs text-slate-500">Belum ada pengingat servis yang perlu ditindaklanjuti.</p>
                @endforelse
            </div>
            <a href="{{ route('owner.pengingat') }}" class="inline-flex text-xs font-semibold text-blue-700 hover:underline">Kelola semua pengingat</a>
        </div>
    </div>

    <!-- Bagian Bawah: Status Bay & Antrean Servis Aktif & Stok Kritis -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Tabel Antrean Aktif (2 Kolom) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Status Bay & Antrean Servis Aktif</h3>
                    <p class="text-xs text-slate-500">Daftar kendaraan yang sedang berada dalam penanganan atau antrean</p>
                </div>
                <button type="button" onclick="window.location.reload()" class="text-xs font-medium text-blue-700 hover:underline">Refresh Status</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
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
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 font-mono font-bold text-blue-700">{{ $workOrder->work_order_number }}</td>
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
                                <td class="py-3 text-right">
                                    <a href="{{ route('owner.antrean') }}" class="text-xs font-medium text-blue-700 hover:underline">Kelola</a>
                                </td>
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
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Stok Sparepart Kritis</h3>
                    <p class="text-[10px] text-slate-500">Item di bawah batas minimum</p>
                </div>
                <span class="text-[10px] bg-red-50 text-red-700 px-2.5 py-0.5 rounded-full font-bold">{{ $criticalParts->count() }} Item</span>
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
                        <a href="{{ route('owner.stok') }}" class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold px-3 py-1.5 rounded-lg shadow-sm transition">Kelola Stok</a>
                    </div>
                @empty
                    <p class="py-4 text-center text-xs text-slate-500">Tidak ada sparepart yang berada di bawah stok minimum.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-tenant-layout>
