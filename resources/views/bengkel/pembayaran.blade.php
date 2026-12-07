<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran {{ $order['sale']->invoice_number }} - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
    <style>
        @media print {
            body { background: white !important; color: black !important; }
            .no-print { display: none !important; }
            .receipt { border: 0 !important; box-shadow: none !important; color: black !important; }
        }
        .qris-code svg { width: 100%; height: 100%; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    @php
        $isPaid = $order['sale']->status === 'completed' || $order['payment']->status === 'completed';
        $isCancelled = $order['sale']->status === 'cancelled' || $order['payment']->status === 'cancelled';
        $canPay = ! $isPaid && ! $isCancelled && $order['payment']->status === 'pending';
        $paymentStatusLabel = $isPaid ? 'Lunas' : ($isCancelled ? 'Dibatalkan' : 'Belum dibayar');
    @endphp

    <header class="no-print border-b border-slate-200 bg-white px-4 py-4 sm:px-6 shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-600 font-bold text-white">A</div>
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-amber-700">Konfirmasi Pembayaran</p>
                    <h1 class="text-sm font-bold text-slate-900">Checkout Pembayaran</h1>
                </div>
            </div>
            <a href="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="rounded-lg border border-[#3F3F46] bg-[#27272A] px-3 py-2 text-xs text-zinc-300 transition hover:border-[#52525B] hover:!text-white">Kembali ke Katalog</a>
        </div>
    </header>

    <main class="mx-auto grid max-w-5xl gap-6 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[1.2fr_.8fr]">
        <div class="space-y-5">
            @if (session('success'))
                <p role="status" class="no-print rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="no-print rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ session('error') }}</p>
            @endif
            @if ($errors->any())
                <p role="alert" class="no-print rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</p>
                        <p class="mt-1 text-[10px] text-slate-500">Penerima pembayaran</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-[10px] font-semibold {{ $isPaid ? 'bg-green-50 text-green-700' : ($isCancelled ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-amber-700') }}">
                        {{ $paymentStatusLabel }}
                    </span>
                </div>
                <div class="mt-4 flex flex-wrap justify-between gap-3">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Kode invoice</p>
                        <p class="mt-1 break-all font-mono text-sm font-bold text-amber-700">{{ $order['sale']->invoice_number }}</p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="text-[10px] text-slate-500">Pelanggan</p>
                        <p class="mt-1 text-xs font-medium text-slate-900">{{ $order['sale']->customer_name }}</p>
                    </div>
                </div>
                @if ($order['sale']->delivery_address)
                    <p class="mt-4 border-t border-slate-200 pt-3 text-[11px] text-slate-500">Alamat penerima: <span class="text-slate-900">{{ $order['sale']->delivery_address }}</span></p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-sm font-bold text-slate-900">Rincian transaksi</h2>
                <div class="mt-3 divide-y divide-slate-200">
                    @foreach ($order['items'] as $item)
                        <div class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <p class="text-xs font-medium text-slate-900">{{ $item->item_name }}</p>
                                <p class="mt-1 text-[10px] text-slate-500">{{ $item->sku ?: 'Item transaksi' }} · {{ number_format($item->quantity, 0, ',', '.') }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                            </div>
                            <p class="shrink-0 text-xs font-semibold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 space-y-2 border-t border-slate-200 pt-4 text-xs">
                    <div class="flex justify-between gap-4 text-slate-500">
                        <span>Subtotal</span>
                        <span>Rp {{ number_format($order['sale']->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ((float) $order['sale']->fulfillment_fee > 0)
                        <div class="flex justify-between gap-4 text-slate-500">
                            <span>Biaya pemenuhan</span>
                            <span>Rp {{ number_format($order['sale']->fulfillment_fee, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-sm font-bold text-slate-900">
                        <span>Total tagihan</span>
                        <span>Rp {{ number_format($order['sale']->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            @if ($isPaid)
                <section id="receipt" class="receipt rounded-2xl border border-green-200 bg-white p-5 text-gray-900 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-widest text-green-700">Bukti pembayaran</p>
                            <h2 class="mt-1 text-lg font-bold">Struk Lunas</h2>
                            <p class="mt-1 text-xs">{{ $tenant->getAttribute('tenant_name') }}</p>
                        </div>
                        <p class="font-mono text-xs font-semibold">{{ $order['sale']->invoice_number }}</p>
                    </div>
                    <div class="mt-4 space-y-2 text-xs">
                        @foreach ($order['items'] as $item)
                            <div class="flex justify-between gap-3">
                                <span>{{ $item->item_name }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                                <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex justify-between border-t border-gray-200 pt-3 text-sm font-bold">
                        <span>Total dibayar</span>
                        <span>Rp {{ number_format($order['payment']->amount, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-2 text-[10px] text-slate-600">Metode: {{ $paymentMethods[$order['payment']->payment_method] ?? $paymentDetails['label'] ?? $order['payment']->payment_method }} · {{ $order['payment']->paid_at ? \Illuminate\Support\Carbon::parse($order['payment']->paid_at)->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : now('Asia/Jakarta')->format('d M Y H:i').' WIB' }}</p>
                    <button type="button" onclick="window.print()" class="no-print mt-5 rounded-lg bg-amber-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-amber-700">Cetak struk</button>
                </section>
            @elseif ($isCancelled)
                <p class="rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-600">Transaksi ini telah dibatalkan.</p>
            @endif
        </div>

        @if ($canPay)
            <section class="no-print h-fit rounded-2xl border border-amber-500/20 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-sm font-bold text-slate-900">Pilih metode pembayaran</h2>
                <p class="mt-1 text-[11px] text-slate-500">Pilih metode pembayaran dan ikuti petunjuk pada tagihan.</p>
                @unless ($sandboxEnabled)
                    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700">Pembayaran digital belum tersedia karena penyedia pembayaran belum dikonfigurasi. Untuk sementara, pilih Bayar di Toko.</p>
                @endunless

                <div class="mt-4 grid grid-cols-2 gap-2">
                    @foreach ($paymentMethods as $method => $label)
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.metode', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}">
                            @csrf
                            <input type="hidden" name="payment_method" value="{{ $method }}">
                            <button type="submit" class="w-full rounded-xl border px-3 py-3 text-left text-[11px] font-semibold transition {{ $selectedMethod === $method ? 'border-amber-500 bg-amber-600/15 text-amber-700' : 'border-slate-200 bg-white text-slate-600 hover:border-amber-500' }}">
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>

                @if ($selectedMethod === 'qris')
                    @if (! $sandboxEnabled)
                        <p class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">Metode QRIS belum tersedia untuk tagihan ini. Silakan pilih metode pembayaran lain atau hubungi bengkel.</p>
                    @elseif ($order['active'] && $qrisSvg)
                        <div class="mt-5 flex flex-col items-center gap-4 text-center">
                            <div class="qris-code w-44 h-44 mx-auto rounded-xl border border-zinc-200 p-2 bg-white" aria-label="Kode QRIS">{!! $qrisSvg !!}</div>
                            <div class="w-full space-y-2">
                                <p class="text-sm font-semibold leading-relaxed text-slate-900">Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking Anda, lalu klik Konfirmasi Pembayaran.</p>
                                <p class="text-base font-bold text-amber-700">Nominal: Rp {{ number_format($order['payment']->amount, 0, ',', '.') }}</p>
                                <p class="text-xs text-slate-500">Referensi: <span class="font-mono text-slate-900">{{ $order['attempt']->payment_reference }}</span></p>
                                <p class="text-xs text-slate-500">Berlaku sampai {{ \Illuminate\Support\Carbon::parse($order['attempt']->expires_at)->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.confirm', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}" class="mt-5">
                            @csrf
                            <input type="hidden" name="payment_method" value="qris">
                            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 text-xs font-bold text-white transition hover:bg-amber-700">Konfirmasi Pembayaran</button>
                        </form>
                    @else
                        <p class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">{{ $order['expired'] ? 'QRIS sebelumnya kedaluwarsa. Buat tagihan baru.' : 'Tampilkan kode QRIS untuk melihat instruksi pembayaran.' }}</p>
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.metode', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="payment_method" value="qris">
                            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 text-xs font-bold text-white hover:bg-amber-700">{{ $order['expired'] ? 'Buat QRIS baru' : 'Tampilkan kode QRIS' }}</button>
                        </form>
                    @endif
                @elseif (! $sandboxEnabled && $selectedMethod !== 'cash')
                    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700">
                        Pembayaran digital belum tersedia karena penyedia pembayaran belum dikonfigurasi. Pilih Bayar di Toko atau hubungi bengkel.
                    </p>
                @elseif ($selectedMethod && str_starts_with($selectedMethod, 'va_') && $virtualAccountNumber)
                    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">{{ $paymentMethods[$selectedMethod] }}</p>
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <p id="virtual-account-number" class="font-mono text-lg font-bold tracking-wider text-slate-900">{{ $virtualAccountNumber }}</p>
                            <button type="button" onclick="copyVirtualAccount()" class="rounded-lg border border-slate-300 px-3 py-2 text-[10px] font-semibold text-amber-700 hover:border-amber-500">Salin</button>
                        </div>
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">Selesaikan pembayaran menggunakan nomor Virtual Account di atas, lalu konfirmasikan pembayaran.</p>
                    </div>
                    @if ($methodReady)
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.confirm', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}" class="mt-5">
                            @csrf
                            <input type="hidden" name="payment_method" value="{{ $selectedMethod }}">
                            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 text-xs font-bold text-white hover:bg-amber-700">Konfirmasi Pembayaran</button>
                        </form>
                    @endif
                @elseif ($selectedMethod === 'ewallet')
                    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold text-slate-900">E-wallet</p>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">Selesaikan pembayaran pada aplikasi penyedia layanan, lalu konfirmasikan pembayaran.</p>
                    </div>
                    @if ($methodReady)
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.confirm', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}" class="mt-5">
                            @csrf
                            <input type="hidden" name="payment_method" value="ewallet">
                            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 text-xs font-bold text-white hover:bg-amber-700">Konfirmasi Pembayaran</button>
                        </form>
                    @endif
                @elseif ($selectedMethod === 'cash')
                    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold text-slate-900">Bayar di Tempat / Ambil di Toko</p>
                        <p class="mt-2 text-[11px] leading-relaxed text-slate-500">Konfirmasi ini mencatat pesanan sebagai menunggu pembayaran. Tagihan baru berstatus lunas setelah kasir bengkel menerima uang tunai.</p>
                    </div>
                    @if ($methodReady)
                        <form method="POST" action="{{ route('user.bengkel.pembayaran.confirm', ['id' => $tenant->getTenantKey(), 'invoice' => $order['sale']->invoice_number]) }}" class="mt-5">
                            @csrf
                            <input type="hidden" name="payment_method" value="cash">
                            <button type="submit" class="w-full rounded-xl bg-amber-600 px-4 py-3 text-xs font-bold text-white hover:bg-amber-700">Konfirmasi Pembayaran</button>
                        </form>
                    @endif
                @else
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">{{ $paymentDetails['instructions'] ?? 'Pilih salah satu metode pembayaran untuk melanjutkan.' }}</p>
                @endif

                @if (! $methodReady && $selectedMethod !== 'qris')
                    <p class="mt-4 text-[10px] text-amber-700">Pilih metode pembayaran di atas untuk menyimpan pilihan.</p>
                @endif
            </section>
        @endif
    </main>

    <script>
        async function copyVirtualAccount() {
            const number = document.getElementById('virtual-account-number').textContent.trim();
            await navigator.clipboard.writeText(number);
        }
    </script>
</body>
</html>
