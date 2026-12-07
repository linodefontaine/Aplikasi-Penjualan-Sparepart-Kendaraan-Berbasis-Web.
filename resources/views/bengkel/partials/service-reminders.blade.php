<section class="max-w-6xl mx-auto px-4 sm:px-6 pb-10">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Pengingat Servis Saya</h2>
            <p class="mt-1 text-xs text-slate-500">Jadwal dari bengkel tempat kendaraan Anda pernah diservis.</p>
        </div>
        <a href="{{ route('user.pengingat') }}" class="text-xs font-semibold text-amber-700 hover:text-amber-800">Lihat semua pengingat</a>
    </div>

    @if ($reminders->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-5 text-xs text-slate-500">
            Belum ada pengingat servis yang terhubung ke akun Anda.
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($reminders as $reminder)
                @php
                    $statusStyle = match ($reminder->display_status) {
                        'overdue' => 'bg-red-100 text-red-800 ring-red-200',
                        'due_soon' => 'bg-amber-100 text-amber-800 ring-amber-200',
                        default => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                    };
                    $statusLabel = match ($reminder->display_status) {
                        'overdue' => 'Terlewat',
                        'due_soon' => 'Jatuh tempo segera',
                        default => 'Terjadwal',
                    };
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">{{ $reminder->tenant_name }}</p>
                            <h3 class="mt-1 text-sm font-bold text-slate-900">{{ $reminder->service_type }}</h3>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold ring-1 {{ $statusStyle }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="mt-3 text-xs font-medium text-slate-800">
                        {{ trim(($reminder->vehicle_brand ?? '').' '.($reminder->vehicle_model ?? '')) ?: 'Kendaraan' }}
                        @if ($reminder->license_plate)
                            <span class="font-mono text-slate-500">· {{ $reminder->license_plate }}</span>
                        @endif
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-600">
                        @if ($reminder->next_service_date)
                            <p>Target tanggal: <strong>{{ \Illuminate\Support\Carbon::parse($reminder->next_service_date)->format('d M Y') }}</strong></p>
                        @endif
                        @if ($reminder->days_remaining !== null)
                            <p>
                                @if ($reminder->days_remaining < 0)
                                    Terlewat {{ abs($reminder->days_remaining) }} hari
                                @elseif ($reminder->days_remaining === 0)
                                    Jatuh tempo hari ini
                                @else
                                    Sisa {{ $reminder->days_remaining }} hari
                                @endif
                            </p>
                        @endif
                        @if ($reminder->remaining_km !== null)
                            <p>Estimasi {{ number_format($reminder->remaining_km, 0, ',', '.') }} km lagi (target {{ number_format($reminder->next_odometer_target, 0, ',', '.') }} km)</p>
                        @endif
                    </div>
                    <a href="{{ route('user.bengkel.detail', ['id' => $reminder->tenant_id, 'service_id' => $reminder->booking_service_id, 'service_type' => $reminder->service_type]) }}#booking"
                       class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-amber-700">
                        Booking Servis Sekarang
                    </a>
                </article>
            @endforeach
        </div>
    @endif
</section>
