<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Riwayat - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { background: white !important; color: black !important; }
            .no-print { display: none !important; }
            .receipt,
            .receipt * { color: black !important; }
            .receipt { background: white !important; border: 0 !important; box-shadow: none !important; }
            .receipt * { background: transparent !important; }
            .receipt [class*="border-"] { border-color: #ddd !important; }
        }
    </style>
</head>

<body class="min-h-screen bg-[#0b0f19] font-sans text-gray-200">
    @php
        $isWorkOrder = $entryType === 'work_order';
        $paymentStatus = $payment?->status;
        $isPaid = $paymentStatus === 'completed' || (! $isWorkOrder && $record->status === 'completed');
        $isCancelled = $paymentStatus === 'cancelled' || $record->status === 'cancelled';
        $statusLabel = $isPaid
            ? 'Lunas'
            : ($isCancelled
                ? 'Dibatalkan'
                : ($paymentStatus === 'pending' || (! $isWorkOrder && $record->status === 'pending')
                    ? 'Menunggu pembayaran'
                    : ucfirst(str_replace('_', ' ', $record->status))));
        $recordDate = $isWorkOrder ? $record->created_at : ($record->sold_at ?? $record->created_at);
        $number = $isWorkOrder ? $record->work_order_number : $record->invoice_number;
        $vehicle = $isWorkOrder ? $record : ($workOrder ?? null);
    @endphp

    <header class="no-print border-b border-gray-800/80 bg-[#0b0f19]/90 px-4 py-4 sm:px-6">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-4">
            <a href="{{ route('user.riwayat') }}" class="rounded-lg border border-gray-700 px-3 py-2 text-xs text-gray-300 transition hover:border-blue-500 hover:text-white">← Kembali ke Riwayat</a>
            <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="text-right text-xs font-semibold text-blue-300 transition hover:text-blue-200">{{ $tenant->getAttribute('tenant_name') }} · Profil Bengkel</a>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-7 sm:px-6 sm:py-10">
        <section class="receipt rounded-2xl border border-gray-800 bg-[#111827] p-5 shadow-lg sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-800 pb-5">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-400">{{ $isWorkOrder ? 'Riwayat servis' : 'Riwayat transaksi sparepart' }}</p>
                    <h1 class="mt-1 text-xl font-bold text-white">{{ $isWorkOrder ? 'Detail Work Order' : 'Detail Invoice' }}</h1>
                    <p class="mt-1 text-xs text-gray-400">
                        <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="text-blue-300 hover:text-blue-200">{{ $tenant->getAttribute('tenant_name') }}</a>
                    </p>
                </div>
                <span class="rounded-full border border-gray-700 px-3 py-1 text-[10px] font-semibold {{ $isPaid ? 'border-green-500/30 bg-green-500/10 text-green-300' : ($isCancelled ? 'bg-gray-700 text-gray-300' : 'border-amber-500/30 bg-amber-500/10 text-amber-300') }}">
                    {{ $statusLabel }}
                </span>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-gray-500">{{ $isWorkOrder ? 'Nomor Work Order' : 'Nomor Invoice' }}</p>
                    <p class="mt-1 break-all font-mono text-sm font-bold text-blue-300">{{ $number }}</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-gray-500">Tanggal & waktu</p>
                    <p class="mt-1 text-xs text-gray-200">{{ \Illuminate\Support\Carbon::parse($recordDate)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H:i') }} WIB</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-gray-500">Pelanggan</p>
                    <p class="mt-1 text-xs text-gray-200">{{ $record->customer_name }}</p>
                </div>
                @if ($vehicle)
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-gray-500">Kendaraan</p>
                        <p class="mt-1 text-xs text-gray-200">{{ $vehicle->vehicle_brand }} {{ $vehicle->vehicle_model }} {{ $vehicle->vehicle_year }} <span class="text-gray-400">({{ $vehicle->license_plate }})</span></p>
                    </div>
                @endif
            </div>

            @if ($isWorkOrder)
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-gray-800 bg-[#0b0f19]/50 p-4">
                        <p class="text-[10px] uppercase tracking-wider text-gray-500">Status pengerjaan</p>
                        <p class="mt-1 text-xs font-semibold text-white">{{ $statusLabel }}</p>
                        @if ($record->mechanic_name)
                            <p class="mt-2 text-[11px] text-gray-400">Mekanik: {{ $record->mechanic_name }}</p>
                        @endif
                    </div>
                    <div class="rounded-xl border border-gray-800 bg-[#0b0f19]/50 p-4">
                        <p class="text-[10px] uppercase tracking-wider text-gray-500">Keluhan</p>
                        <p class="mt-1 whitespace-pre-line text-xs text-gray-200">{{ $record->complaint ?: 'Tidak ada catatan keluhan.' }}</p>
                        @if ($record->diagnosis)
                            <p class="mt-2 text-[10px] uppercase tracking-wider text-gray-500">Diagnosis</p>
                            <p class="mt-1 whitespace-pre-line text-xs text-gray-200">{{ $record->diagnosis }}</p>
                        @endif
                    </div>
                </div>

                @if ($services->isNotEmpty())
                    <section class="mt-6">
                        <h2 class="text-sm font-bold text-white">Jasa servis</h2>
                        <div class="mt-2 divide-y divide-gray-800">
                            @foreach ($services as $service)
                                <div class="flex justify-between gap-4 py-3 text-xs">
                                    <span class="text-gray-200">{{ $service->service_name }} × {{ number_format($service->quantity, 0, ',', '.') }}</span>
                                    <span class="shrink-0 text-gray-300">Rp {{ number_format($service->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($workOrderParts->isNotEmpty())
                    <section class="mt-5">
                        <h2 class="text-sm font-bold text-white">Sparepart pada servis</h2>
                        <div class="mt-2 divide-y divide-gray-800">
                            @foreach ($workOrderParts as $part)
                                <div class="flex justify-between gap-4 py-3 text-xs">
                                    <span class="text-gray-200">{{ $part->part_name }} · {{ $part->sku }} × {{ number_format($part->quantity, 2, ',', '.') }}</span>
                                    <span class="shrink-0 text-gray-300">Rp {{ number_format($part->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($sales->isNotEmpty())
                    <section class="mt-6">
                        <h2 class="text-sm font-bold text-white">Invoice & pembayaran</h2>
                        @foreach ($sales as $sale)
                            @php
                                $salePaid = $sale->payment?->status === 'completed' || $sale->status === 'completed';
                                $saleCancelled = $sale->payment?->status === 'cancelled' || $sale->status === 'cancelled';
                            @endphp
                            <div class="mt-3 rounded-xl border border-gray-800 bg-[#0b0f19]/50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-mono text-xs font-semibold text-blue-300">{{ $sale->invoice_number }}</p>
                                        <p class="mt-1 text-[10px] text-gray-400">Status pembayaran: {{ $salePaid ? 'Lunas' : ($saleCancelled ? 'Dibatalkan' : ($sale->payment?->status ? ucfirst($sale->payment->status) : ucfirst($sale->status))) }}</p>
                                    </div>
                                    <p class="text-xs font-bold text-white">Rp {{ number_format($sale->total, 0, ',', '.') }}</p>
                                </div>
                                @if ($sale->items->isNotEmpty())
                                    <div class="mt-3 divide-y divide-gray-800 border-t border-gray-800">
                                        @foreach ($sale->items as $item)
                                            <div class="flex justify-between gap-3 py-2 text-[11px]">
                                                <span class="text-gray-300">{{ $item->item_name }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                                                <span class="shrink-0 text-gray-400">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($sale->can_pay)
                                    <a href="{{ route('user.bengkel.pembayaran', ['id' => $tenant->getTenantKey(), 'invoice' => $sale->invoice_number]) }}" class="no-print mt-3 inline-flex rounded-lg bg-blue-600 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-blue-700">Lanjutkan Pembayaran</a>
                                @elseif ($salePaid)
                                    <a href="{{ route('user.bengkel.pembayaran', ['id' => $tenant->getTenantKey(), 'invoice' => $sale->invoice_number]) }}" class="no-print mt-3 inline-flex rounded-lg border border-green-500/30 bg-green-500/10 px-3 py-2 text-[11px] font-semibold text-green-300 transition hover:bg-green-500/20">Lihat Struk Pembayaran</a>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endif
            @else
                <section class="mt-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-sm font-bold text-white">Rincian item</h2>
                        <p class="text-[10px] text-gray-400">Status pembayaran: {{ $isPaid ? 'Lunas' : ($isCancelled ? 'Dibatalkan' : ($payment?->status ? ucfirst($payment->status) : ucfirst($record->status))) }}</p>
                    </div>
                    <div class="mt-2 divide-y divide-gray-800">
                        @forelse ($items as $item)
                            <div class="flex items-start justify-between gap-4 py-3">
                                <div>
                                    <p class="text-xs font-medium text-gray-200">{{ $item->item_name }}</p>
                                    <p class="mt-1 text-[10px] text-gray-400">{{ $item->sku ?: 'Item transaksi' }} · {{ number_format($item->quantity, 0, ',', '.') }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                                </div>
                                <p class="shrink-0 text-xs text-gray-300">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                            </div>
                        @empty
                            <p class="py-3 text-xs text-gray-400">Tidak ada rincian item tersimpan untuk invoice ini.</p>
                        @endforelse
                    </div>
                    <div class="mt-2 space-y-2 border-t border-gray-800 pt-4 text-xs">
                        <div class="flex justify-between gap-4 text-gray-400"><span>Subtotal</span><span>Rp {{ number_format($record->subtotal, 0, ',', '.') }}</span></div>
                        @if ((float) $record->discount > 0)
                            <div class="flex justify-between gap-4 text-gray-400"><span>Diskon</span><span>− Rp {{ number_format($record->discount, 0, ',', '.') }}</span></div>
                        @endif
                        @if ((float) ($record->fulfillment_fee ?? 0) > 0)
                            <div class="flex justify-between gap-4 text-gray-400"><span>Biaya pemenuhan</span><span>Rp {{ number_format($record->fulfillment_fee, 0, ',', '.') }}</span></div>
                        @endif
                        <div class="flex justify-between gap-4 border-t border-gray-800 pt-3 text-sm font-bold text-white"><span>Total</span><span>Rp {{ number_format($total, 0, ',', '.') }}</span></div>
                    </div>
                    @if ($workOrder)
                        <p class="mt-4 text-[11px] text-gray-400">Work Order: <a class="font-mono text-blue-300 hover:text-blue-200" href="{{ route('user.riwayat.detail', ['tenant' => $tenant->getTenantKey(), 'code' => $workOrder->work_order_number]) }}">{{ $workOrder->work_order_number }}</a></p>
                    @endif
                </section>

                @if ($payment)
                    <p class="mt-4 border-t border-gray-800 pt-4 text-[11px] text-gray-400">
                        Metode pembayaran: <span class="text-gray-200">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</span>
                        @if ($payment->paid_at)
                            · Dibayar {{ \Illuminate\Support\Carbon::parse($payment->paid_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H:i') }} WIB
                        @endif
                    </p>
                @endif
            @endif

            <div class="no-print mt-7 flex flex-wrap gap-2 border-t border-gray-800 pt-5">
                <button type="button" onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-700">Cetak / Lihat Struk</button>
                @if (! $isWorkOrder && $record->can_pay)
                    <a href="{{ route('user.bengkel.pembayaran', ['id' => $tenant->getTenantKey(), 'invoice' => $record->invoice_number]) }}" class="rounded-lg border border-blue-500/40 bg-blue-500/10 px-4 py-2.5 text-xs font-semibold text-blue-200 transition hover:bg-blue-500/20">Lanjutkan Pembayaran</a>
                @elseif (! $isWorkOrder && $isPaid)
                    <a href="{{ route('user.bengkel.pembayaran', ['id' => $tenant->getTenantKey(), 'invoice' => $record->invoice_number]) }}" class="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-2.5 text-xs font-semibold text-green-300 transition hover:bg-green-500/20">Lihat Struk Pembayaran</a>
                @endif
            </div>
        </section>
    </main>
</body>

</html>
