<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Paket Bengkel - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>

<body class="min-h-screen bg-slate-50 px-4 py-8 font-sans text-slate-900 sm:py-12">
    <main class="mx-auto w-full max-w-3xl space-y-6">
        <header class="space-y-2 text-center">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Pendaftaran Bengkel</p>
            <h1 class="text-2xl font-bold text-slate-900">Pembayaran Paket Langganan</h1>
            <p class="text-sm text-slate-500">Pilih metode pembayaran untuk melanjutkan pengaktifan tenant dan akses Owner.</p>
        </header>

        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Ringkasan Pendaftaran</h2>
            <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs text-slate-500">Nama bengkel</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs text-slate-500">Domain</dt>
                    <dd class="mt-1 break-all font-mono text-sm font-semibold text-slate-900">{{ $domain ?? 'Domain belum tersedia' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs text-slate-500">Nama paket</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $invoice->package_name }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs text-slate-500">Kode invoice</dt>
                    <dd class="mt-1 break-all font-mono text-sm font-semibold text-amber-700">{{ $invoice->invoice_number }}</dd>
                </div>
                <div class="rounded-xl border border-amber-400/40 bg-blue-600/5 p-4">
                    <dt class="text-xs text-slate-500">Harga bulanan</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-900">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</dd>
                </div>
            </dl>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($sandboxEnabled)
                <form method="POST" action="{{ route('tenant.payment.confirm', ['tenant' => $tenant->getTenantKey()]) }}" class="mt-7 space-y-5">
                @csrf
                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold text-slate-900">Pilih metode pembayaran</legend>
                    @foreach ([
                        'qris' => 'QRIS',
                        'va_bca' => 'Virtual Account BCA',
                        'va_bri' => 'Virtual Account BRI',
                        'va_mandiri' => 'Virtual Account Mandiri',
                    ] as $method => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 transition hover:border-amber-400">
                            <input type="radio" name="payment_method" value="{{ $method }}" required @checked(old('payment_method', $invoice->payment_method ?? 'qris') === $method) class="accent-amber-400">
                            <span class="text-sm font-semibold text-slate-900">{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <button type="submit" class="w-full rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-sm shadow-amber-900/25 transition hover:bg-blue-700">
                    Konfirmasi Pembayaran
                </button>
                <p class="text-center text-xs text-slate-500">Akses Owner akan diaktifkan setelah konfirmasi pembayaran dicatat.</p>
                </form>
            @else
                <p role="status" class="mt-7 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Pembayaran digital belum tersedia karena penyedia pembayaran belum dikonfigurasi. Tagihan tetap menunggu dan akses tenant belum diaktifkan.
                </p>
            @endif

            <div class="mt-6 border-t border-slate-200 pt-4 text-center">
                <a href="{{ route('user.menu') }}" class="text-xs text-slate-500 transition hover:text-slate-900">← Kembali ke Menu Utama</a>
            </div>
        </section>
    </main>
</body>

</html>
