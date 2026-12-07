<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pembayaran - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
    <style>
        @media print {
            body { background: white !important; color: black !important; }
            body > main > header { display: none !important; }
            body > main > section > :not(#receipt) { display: none !important; }
            #receipt { display: block !important; border: 0 !important; box-shadow: none !important; color: black !important; }
            #receipt button { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-700">{{ $tenantName }}</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Checkout Pembayaran</h1>
            </div>
            <a href="{{ route('owner.kasir') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-xs text-slate-600 hover:bg-slate-50">Kembali ke kasir</a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
        @endif

        <section
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8"
            data-payment-status
            data-status-url="{{ route('owner.kasir.payment.status', ['invoice' => $sale->invoice_number]) }}"
        >
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Nomor invoice</p>
                    <p class="mt-1 font-mono text-sm font-bold text-amber-700">{{ $sale->invoice_number }}</p>
                </div>
                <span id="payment-status" class="rounded-full px-3 py-1 text-[10px] font-semibold {{ $payment->status === 'completed' ? 'bg-green-500/15 text-green-700' : 'bg-blue-600/15 text-amber-700' }}">
                    {{ $payment->status === 'completed' ? 'Pembayaran berhasil' : ($payment->status === 'cancelled' ? 'Transaksi dibatalkan' : ($expired ? 'Tagihan kedaluwarsa' : 'Menunggu pembayaran')) }}
                </span>
            </div>

            <div class="mt-5 flex items-center justify-between gap-4">
                <span class="text-xs text-slate-500">Total transaksi</span>
                <strong class="text-lg text-slate-900">Rp {{ number_format($sale->total, 0, ',', '.') }}</strong>
            </div>
            <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                <p class="text-xs font-semibold text-slate-900">Rincian item</p>
                @foreach ($items as $item)
                    <div class="flex justify-between gap-3 text-[11px]">
                        <span class="text-slate-600">{{ $item->item_name }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                        <span class="shrink-0 text-slate-600">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <p class="text-[10px] text-slate-500">Metode: {{ $paymentMethods[$payment->payment_method] ?? $payment->payment_method }}</p>
            </div>

            @if ($sandboxEnabled)
                <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-700">
                    Pastikan pembayaran telah diterima melalui kanal resmi sebelum mencatat pelunasan.
                </p>
            @endif

            @if ($payment->status === 'completed')
                <div id="receipt" class="mt-6 rounded-xl border border-green-200 bg-white p-4 text-gray-900">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-green-700">Struk Lunas</p>
                    <p class="mt-1 text-sm font-bold">{{ $tenantName }}</p>
                    <p class="mt-1 font-mono text-xs">{{ $sale->invoice_number }}</p>
                    <p class="mt-3 border-t border-gray-200 pt-3 text-sm font-bold">Total dibayar Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                    <p class="mt-1 text-[10px]">Metode: {{ $paymentMethods[$payment->payment_method] ?? $payment->payment_method }} · {{ $payment->paid_at ? \Illuminate\Support\Carbon::parse($payment->paid_at)->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : now('Asia/Jakarta')->format('d M Y H:i').' WIB' }}</p>
                    <button type="button" onclick="window.print()" class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Cetak struk</button>
                </div>
            @elseif ($payment->status === 'cancelled')
                <p class="mt-6 rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-600">Transaksi ini telah dibatalkan.</p>
            @elseif ($active && $qrisSvg)
                <div class="mt-6 grid gap-6 sm:grid-cols-[1fr_1.2fr] sm:items-center">
                    <div class="mx-auto rounded-2xl bg-white p-3" aria-label="Kode QRIS">
                        {!! $qrisSvg !!}
                    </div>
                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-slate-900">Pindai kode QRIS</p>
                        <p class="text-[11px] leading-relaxed text-slate-500">Pastikan pembayaran QRIS diterima melalui kanal resmi sebelum mencatat pelunasan.</p>
                        <p class="text-[10px] text-slate-500">Referensi: <span class="font-mono text-slate-600">{{ $attempt->payment_reference }}</span></p>
                        <p class="text-xs text-slate-500">Berlaku sampai <span id="qris-countdown" data-expires-at="{{ $expiresAtIso }}" class="font-semibold text-amber-700">--:--</span></p>
                    </div>
                </div>

                @if ($sandboxEnabled)
                    <form method="POST" action="{{ route('owner.kasir.payment.confirm', ['invoice' => $sale->invoice_number]) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-bold text-white hover:bg-blue-700">Konfirmasi setelah pembayaran terverifikasi</button>
                    </form>
                @endif
            @elseif (str_starts_with($payment->payment_method, 'va_') && $virtualAccountNumber)
                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-[10px] uppercase tracking-wider text-slate-500">{{ $paymentMethods[$payment->payment_method] }}</p>
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p id="virtual-account-number" class="font-mono text-lg font-bold tracking-wider text-slate-900">{{ $virtualAccountNumber }}</p>
                        <button type="button" onclick="copyVirtualAccount()" class="rounded-lg border border-slate-300 px-3 py-2 text-[10px] font-semibold text-amber-700 hover:border-amber-500">Salin</button>
                    </div>
                    <p class="mt-3 text-[10px] leading-relaxed text-slate-500">Pastikan transfer melalui Virtual Account berhasil dan diterima sebelum mencatat pelunasan.</p>
                </div>
                @if ($payment->status === 'pending')
                    <form method="POST" action="{{ route('owner.kasir.payment.confirm', ['invoice' => $sale->invoice_number]) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-bold text-white hover:bg-blue-700">Konfirmasi setelah pembayaran terverifikasi</button>
                    </form>
                @endif
            @elseif (str_starts_with($payment->payment_method, 'va_') && $payment->status === 'pending')
                <p class="mt-6 rounded-xl bg-amber-50 p-4 text-center text-xs text-amber-700">Virtual Account belum tersedia karena penyedia pembayaran belum dikonfigurasi. Gunakan pelunasan langsung di kasir setelah pembayaran diterima.</p>
            @elseif ($payment->payment_method === 'ewallet' && $payment->status === 'pending')
                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-semibold text-slate-900">E-wallet</p>
                    <p class="mt-2 text-[11px] text-slate-500">Verifikasi transaksi melalui aplikasi penyedia pembayaran sebelum mencatat pelunasan.</p>
                </div>
                @if ($sandboxEnabled)
                    <form method="POST" action="{{ route('owner.kasir.payment.confirm', ['invoice' => $sale->invoice_number]) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-bold text-white hover:bg-blue-700">Konfirmasi setelah pembayaran terverifikasi</button>
                    </form>
                @else
                    <p class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">E-wallet belum tersedia karena penyedia pembayaran belum dikonfigurasi.</p>
                @endif
            @else
                @if ($expired)
                    <p class="mt-6 rounded-xl bg-amber-50 p-4 text-center text-xs text-amber-700">Tagihan sebelumnya kedaluwarsa. Buat QRIS baru untuk melanjutkan.</p>
                @elseif ($attempt && $attempt->status === 'failed')
                    <p class="mt-6 rounded-xl bg-red-50 p-4 text-center text-xs text-red-700">Metode pembayaran tidak merespons. Silakan coba kembali atau pilih metode lain.</p>
                @endif

                @if ($payment->payment_method === 'qris' && $sandboxEnabled && $payment->status === 'pending')
                    <form method="POST" action="{{ route('owner.kasir.payment.create', ['invoice' => $sale->invoice_number]) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-bold text-white hover:bg-blue-700">
                            {{ $attempt ? 'Buat QRIS baru' : 'Buat tagihan QRIS' }}
                        </button>
                    </form>
                @else
                    <p class="mt-6 rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-600">Metode pembayaran QRIS belum tersedia. Silakan pilih metode lain atau hubungi administrator.</p>
                @endif
            @endif

            @if ($payment->status === 'pending')
                <form method="POST" action="{{ route('owner.kasir.payment.cancel', ['invoice' => $sale->invoice_number]) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-red-500/40 px-4 py-3 text-xs font-semibold text-red-700 hover:bg-red-50">Batalkan transaksi & kembalikan stok</button>
                </form>
            @endif
        </section>
    </main>

    <script>
        (() => {
            const paymentPanel = document.querySelector('[data-payment-status]');
            const statusLabel = document.getElementById('payment-status');
            const countdown = document.getElementById('qris-countdown');
            let reloaded = false;

            if (countdown) {
                const expiresAt = new Date(countdown.dataset.expiresAt).getTime();
                const updateCountdown = () => {
                    const secondsLeft = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
                    const minutes = Math.floor(secondsLeft / 60).toString().padStart(2, '0');
                    const seconds = (secondsLeft % 60).toString().padStart(2, '0');
                    countdown.textContent = `${minutes}:${seconds}`;
                };
                updateCountdown();
                window.setInterval(updateCountdown, 1000);
            }

            const refreshPaymentStatus = async () => {
                try {
                    const response = await fetch(paymentPanel.dataset.statusUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) {
                        throw new Error('Status pembayaran tidak dapat diperbarui.');
                    }

                    const result = await response.json();
                    if (result.status === 'paid' || result.status === 'expired' || result.status === 'cancelled') {
                        if (!reloaded) {
                            reloaded = true;
                            window.location.reload();
                        }
                    }
                } catch (error) {
                    statusLabel.textContent = 'Status pembayaran sementara tidak dapat diperbarui.';
                }
            };

            window.setInterval(refreshPaymentStatus, 3000);
        })();
    </script>
</body>
</html>
