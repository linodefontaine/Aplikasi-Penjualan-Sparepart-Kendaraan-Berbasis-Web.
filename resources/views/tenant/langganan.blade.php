<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Langganan &amp; Tagihan - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto max-w-6xl space-y-6 p-4 sm:p-8">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Billing Owner</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Langganan &amp; Tagihan</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $tenant->getAttribute('tenant_name') }}</p>
            </div>
            <a href="{{ route('owner.home') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-medium text-slate-600 transition hover:border-amber-500 hover:text-slate-900">Kembali ke Dashboard</a>
        </header>

        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs uppercase tracking-wider text-slate-500">Paket aktif</p>
                <p class="mt-2 text-lg font-bold text-slate-900">{{ $activePackageName }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs uppercase tracking-wider text-slate-500">Mulai berlangganan</p>
                <p class="mt-2 text-lg font-bold text-slate-900">
                    {{ $subscriptionStartsAt ? \Carbon\CarbonImmutable::parse($subscriptionStartsAt)->translatedFormat('d M Y') : 'Belum aktif' }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs uppercase tracking-wider text-slate-500">Berlaku sampai</p>
                <p class="mt-2 text-lg font-bold text-slate-900">
                    {{ $subscriptionEndsAt ? \Carbon\CarbonImmutable::parse($subscriptionEndsAt)->translatedFormat('d M Y') : 'Belum aktif' }}
                </p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Riwayat Invoice Paket</h2>
            </div>
            @if ($invoices->isEmpty())
                <p class="px-5 py-8 text-sm text-slate-500">Belum ada tagihan langganan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-sm">
                        <thead class="bg-white text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Invoice</th>
                                <th class="px-5 py-3">Paket</th>
                                <th class="px-5 py-3">Nominal</th>
                                <th class="px-5 py-3">Metode</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="px-5 py-4 font-mono text-xs text-amber-700">{{ $invoice->invoice_number }}</td>
                                    <td class="px-5 py-4 text-slate-900">{{ $invoice->package_name }}</td>
                                    <td class="px-5 py-4 text-slate-900">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4 text-slate-600">
                                        @if ($invoice->payment_method === 'qris')
                                            QRIS
                                        @elseif ($invoice->payment_method === 'virtual_account')
                                            Virtual Account
                                        @elseif ($invoice->payment_method === 'va_bca')
                                            Virtual Account BCA
                                        @elseif ($invoice->payment_method === 'va_bri')
                                            Virtual Account BRI
                                        @elseif ($invoice->payment_method === 'va_mandiri')
                                            Virtual Account Mandiri
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $invoice->status === 'paid' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">
                                            {{ $invoice->status === 'paid' ? 'Lunas' : 'Menunggu pembayaran' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-500">
                                        {{ \Carbon\CarbonImmutable::parse($invoice->created_at)->translatedFormat('d M Y') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>

</html>
