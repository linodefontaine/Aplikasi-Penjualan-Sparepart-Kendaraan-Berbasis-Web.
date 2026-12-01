<x-tenant-layout
    title="Langganan &amp; Tagihan - AMAHAY"
    headerTitle="Langganan &amp; Tagihan"
    :headerSubtitle="$tenant->getAttribute('tenant_name')"
>
    <section class="grid gap-5 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Paket aktif</p>
            <p class="text-2xl font-bold text-slate-900">{{ $activePackageName }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Mulai berlangganan</p>
            <p class="text-2xl font-bold text-slate-900">
                {{ $subscriptionStartsAt ? \Carbon\CarbonImmutable::parse($subscriptionStartsAt)->translatedFormat('d M Y') : 'Belum aktif' }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-2">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Berlaku sampai</p>
            <p class="text-2xl font-bold text-slate-900">
                {{ $subscriptionEndsAt ? \Carbon\CarbonImmutable::parse($subscriptionEndsAt)->translatedFormat('d M Y') : 'Belum aktif' }}
            </p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Invoice Paket</h2>
        </div>
        @if ($invoices->isEmpty())
            <p class="px-6 py-8 text-xs text-slate-500">Belum ada tagihan langganan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5">Invoice</th>
                            <th class="px-6 py-3.5">Paket</th>
                            <th class="px-6 py-3.5">Nominal</th>
                            <th class="px-6 py-3.5">Metode</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($invoices as $invoice)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 font-mono font-bold text-blue-700">{{ $invoice->invoice_number }}</td>
                                <td class="px-6 py-4 font-medium text-slate-900">{{ $invoice->package_name }}</td>
                                <td class="px-6 py-4 text-slate-900">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                <td class="px-6 py-4 text-slate-600">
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
                                <td class="px-6 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $invoice->status === 'paid' ? 'Lunas' : 'Menunggu pembayaran' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-500">
                                    {{ \Carbon\CarbonImmutable::parse($invoice->created_at)->translatedFormat('d M Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-tenant-layout>
