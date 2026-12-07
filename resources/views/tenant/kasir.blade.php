<x-tenant-layout
    title="Kasir / POS - AMAHAY"
    headerTitle="Kasir / POS"
    headerSubtitle="Catat penjualan sparepart, jasa servis, dan konfirmasi pesanan konsumen."
>
    <x-slot:headerActions>
        <input id="kasir-search" type="search" placeholder="Cari nama, SKU sparepart, atau jasa..." aria-label="Cari katalog kasir" class="w-full sm:w-64 bg-white border border-slate-200 rounded-xl px-4 py-1.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-blue-500">
    </x-slot:headerActions>

    <!-- Area Transaksi Layout 2 Kolom -->
    <form method="POST" action="{{ route('owner.kasir.checkout') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        <input type="hidden" name="checkout_idempotency_key" value="{{ old('checkout_idempotency_key', $checkoutIdempotencyKey) }}">

        <div class="lg:col-span-2 space-y-5">
            <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-4">Katalog Sparepart</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse ($parts as $part)
                        <article data-catalog-item data-search-text="{{ strtolower($part->name.' '.$part->sku) }}" class="bg-white border border-slate-200 p-4 rounded-2xl">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-slate-900">{{ $part->name }}</p>
                                    <p class="text-[10px] text-slate-500 font-mono">{{ $part->sku }}</p>
                                </div>
                                <span class="text-[10px] {{ $part->stock > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} px-2 py-0.5 rounded font-medium">Stok: {{ number_format($part->stock, 0, ',', '.') }} {{ $part->unit }}</span>
                            </div>
                            <p class="text-sm font-bold text-emerald-700 mt-4">Rp {{ number_format($part->price, 0, ',', '.') }}</p>
                            <div class="mt-3 flex items-center justify-between gap-3">
                                <label class="flex items-center gap-2 text-[10px] text-slate-600">
                                    <input type="checkbox" name="parts[]" value="{{ $part->id }}" class="rounded border-slate-300 bg-white text-blue-600 focus:ring-blue-500">
                                    Pilih barang
                                </label>
                                <input type="number" name="part_quantities[{{ $part->id }}]" value="1" min="1" max="1000" step="1" aria-label="Jumlah {{ $part->name }}" class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                            </div>
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada sparepart aktif di bengkel ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-4">Katalog Jasa Servis</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse ($services as $service)
                        <article data-catalog-item data-search-text="{{ strtolower($service->name.' '.($service->service_code ?? '')) }}" class="bg-white border border-slate-200 p-4 rounded-2xl">
                            <p class="text-xs font-bold text-slate-900">{{ $service->name }}</p>
                            <p class="text-[10px] text-slate-500 font-mono">{{ $service->service_code ?: 'Jasa servis' }}</p>
                            <p class="text-sm font-bold text-emerald-700 mt-4">Rp {{ number_format($service->price, 0, ',', '.') }}</p>
                            <label class="mt-3 flex items-center gap-2 text-[10px] text-slate-600">
                                <input type="checkbox" name="services[]" value="{{ $service->id }}" class="rounded border-slate-300 bg-white text-blue-600 focus:ring-blue-500">
                                Pilih jasa
                            </label>
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada jasa aktif di bengkel ini.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-200 pb-3">Selesaikan Transaksi</h2>
                <label class="block space-y-1 text-[10px] text-slate-500">
                    <span>Pelanggan (opsional)</span>
                    <select id="checkout-customer" name="customer_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Pelanggan umum</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block space-y-1 text-[10px] text-slate-500">
                    <span>Kendaraan (untuk pengingat servis)</span>
                    <select id="checkout-vehicle" name="vehicle_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Tanpa kendaraan</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" data-customer-id="{{ $vehicle->customer_id }}" data-odometer="{{ $vehicle->odometer }}" @selected(old('vehicle_id') == $vehicle->id)>
                                {{ $vehicle->license_plate }} · {{ $vehicle->brand }} {{ $vehicle->model }} ({{ $vehicle->customer_name }})
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="block space-y-1 text-[10px] text-slate-500">
                    <span>Odometer saat servis (km)</span>
                    <input id="checkout-odometer" type="number" name="odometer" min="0" value="{{ old('odometer') }}" placeholder="Mengikuti catatan kendaraan" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                </label>
                <label class="block space-y-1 text-[10px] text-slate-500">
                    <span>Metode pembayaran</span>
                    <select id="payment-method" name="payment_method" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai</option>
                        <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer bank (konfirmasi kasir)</option>
                        @if ($sandboxEnabled)
                            <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                            <option value="va_bca" @selected(old('payment_method') === 'va_bca')>Virtual Account BCA</option>
                            <option value="va_bri" @selected(old('payment_method') === 'va_bri')>Virtual Account BRI</option>
                            <option value="va_bni" @selected(old('payment_method') === 'va_bni')>Virtual Account BNI</option>
                            <option value="va_mandiri" @selected(old('payment_method') === 'va_mandiri')>Virtual Account Mandiri</option>
                            <option value="ewallet" @selected(old('payment_method') === 'ewallet')>E-wallet</option>
                        @endif
                    </select>
                </label>
                <label id="bank-code-field" hidden class="space-y-1 text-[10px] text-slate-500">
                    <span>Bank pengirim</span>
                    <select id="bank-code" name="bank_code" disabled class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih bank</option>
                        @foreach (config('services.bank_transfer.banks') as $bankCode => $bankName)
                            <option value="{{ $bankCode }}" @selected(old('bank_code') === $bankCode)>{{ $bankName }}</option>
                        @endforeach
                    </select>
                </label>
                <label id="amount-paid-field" class="block space-y-1 text-[10px] text-slate-500">
                    <span>Jumlah diterima</span>
                    <input id="amount-paid" type="number" name="amount_paid" min="0" step="0.01" value="{{ old('amount_paid') }}" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                </label>
                <p id="payment-help" class="text-[10px] text-slate-500">Total dihitung ulang dari harga katalog dan stok saat transaksi disimpan.</p>
                <button id="checkout-submit" type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-700 transition">Simpan & Catat Pembayaran</button>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-200 pb-3 mb-4">Transaksi Terakhir</h2>
                <div class="space-y-3">
                    @forelse ($recentSales as $sale)
                        <article class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2">
                            <div class="flex justify-between gap-2 text-[10px]">
                                <span class="font-mono font-bold text-blue-700">{{ $sale->invoice_number }}</span>
                                <span class="text-slate-500">{{ ucfirst($sale->status) }}</span>
                            </div>
                            <p class="text-xs font-bold text-slate-900">{{ $sale->customer_name ?: 'Pelanggan umum' }}</p>
                            <p class="text-[10px] text-slate-500">{{ $sale->sold_at ? \Illuminate\Support\Carbon::parse($sale->sold_at)->format('d M Y H:i') : 'Belum dibayar' }}</p>
                            <p class="text-sm font-bold text-emerald-700">Rp {{ number_format($sale->total, 0, ',', '.') }}</p>
                            @if ($sale->payment_status === 'pending' && in_array($sale->payment_method, ['qris', 'va_bca', 'va_bri', 'va_bni', 'va_mandiri', 'ewallet'], true))
                                <a href="{{ route('owner.kasir.payment.show', ['invoice' => $sale->invoice_number]) }}" class="inline-flex rounded-lg bg-blue-50 px-3 py-2 text-[10px] font-semibold text-blue-700 ring-1 ring-blue-500/30 hover:bg-blue-100 transition">Proses Pembayaran / Buka Halaman Bayar</a>
                            @endif
                        </article>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-500">Belum ada transaksi di bengkel ini.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </form>

    <section class="space-y-4 border-t border-slate-200 pt-6">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Pesanan Katalog Konsumen</h2>
            <p class="mt-1 text-xs text-slate-500">Konfirmasi pembayaran setelah diterima. Stok akan berkurang setelah konfirmasi.</p>
        </div>
        <div class="grid gap-4 xl:grid-cols-2">
            @forelse ($pendingOrders as $order)
                <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs font-bold text-blue-700">{{ $order->invoice_number }}</p>
                            <p class="mt-1 text-xs font-semibold text-slate-900">{{ $order->customer_name }}</p>
                            @if ($order->customer_phone)
                                <p class="mt-1 text-[11px] text-slate-500">{{ $order->customer_phone }}</p>
                            @endif
                        </div>
                        <span class="rounded-lg bg-amber-50 px-2 py-1 text-[10px] font-medium text-amber-700">Menunggu pembayaran</span>
                    </div>

                    <div class="space-y-2 border-y border-slate-200 py-3 text-xs">
                        @foreach ($pendingOrderItems->get($order->id, collect()) as $item)
                            <div class="flex justify-between gap-3 text-slate-600">
                                <span>{{ $item->item_name }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                                <span class="shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-1 text-[11px] text-slate-500">
                        <p>Pemenuhan: {{ ['pickup' => 'Ambil di bengkel', 'delivery' => 'Diantar bengkel', 'shipping' => 'Dikirim paket'][$order->fulfillment_method] ?? $order->fulfillment_method }}</p>
                        @if ($order->delivery_address)
                            <p>Alamat: {{ $order->delivery_address }}</p>
                        @endif
                        <p>Metode pembayaran: {{ [
                            'bank_transfer' => 'Transfer bank',
                            'e_wallet' => 'E-wallet',
                            'qris' => 'QRIS',
                            'va_bca' => 'Virtual Account BCA',
                            'va_bri' => 'Virtual Account BRI',
                            'va_bni' => 'Virtual Account BNI',
                            'va_mandiri' => 'Virtual Account Mandiri',
                            'cash' => 'Tunai / Kasir',
                        ][$order->payment_method] ?? $order->payment_method }}</p>
                        <p class="pt-1 text-sm font-bold text-emerald-700">Total Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                    </div>

                    @if (in_array(auth()->user()->role, ['Owner', 'Kasir'], true))
                        <form method="POST" action="{{ route('owner.kasir.pesanan.confirm', ['sale' => $order->id]) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                Konfirmasi pembayaran & kurangi stok
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-8 text-center text-xs text-slate-500 xl:col-span-2">
                    Belum ada pesanan sparepart dari konsumen.
                </p>
            @endforelse
        </div>
    </section>

    <section class="space-y-4 border-t border-slate-200 pt-6">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Tagihan Menunggu Pembayaran</h2>
            <p class="mt-1 text-xs text-slate-500">Pastikan pembayaran telah diterima sebelum mengonfirmasi. Stok sparepart diperbarui dalam transaksi yang sama.</p>
        </div>
        <div class="grid gap-4 xl:grid-cols-2">
            @forelse ($pendingInvoices as $invoice)
                <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs font-bold text-blue-700">{{ $invoice->invoice_number }}</p>
                            <p class="mt-1 text-xs font-semibold text-slate-900">{{ $invoice->customer_name ?: 'Pelanggan umum' }}</p>
                            @if ($invoice->work_order_number)
                                <p class="mt-1 text-xs text-slate-500">Work Order {{ $invoice->work_order_number }}</p>
                            @endif
                        </div>
                        <span class="rounded-lg bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700">Menunggu pembayaran</span>
                    </div>

                    <div class="space-y-2 border-y border-slate-200 py-3 text-xs">
                        @forelse ($pendingInvoiceItems->get($invoice->id, collect()) as $item)
                            <div class="flex justify-between gap-3 text-slate-600">
                                <span>{{ $item->item_name }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                                <span class="shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-slate-500">Tidak ada rincian item tersimpan.</p>
                        @endforelse
                    </div>

                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="text-slate-500">Metode: {{ [
                            'qris' => 'QRIS',
                            'va_bca' => 'Virtual Account BCA',
                            'va_bri' => 'Virtual Account BRI',
                            'va_bni' => 'Virtual Account BNI',
                            'va_mandiri' => 'Virtual Account Mandiri',
                            'ewallet' => 'E-wallet',
                            'cash' => 'Tunai',
                            'transfer' => 'Transfer bank',
                        ][$invoice->payment_method] ?? $invoice->payment_method }}</span>
                        <strong class="text-sm text-slate-900">Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong>
                    </div>

                    <form method="POST" action="{{ route('owner.kasir.pending-payment.confirm', ['sale' => $invoice->id]) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-[#DC2626] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#B91C1C]">
                            Konfirmasi pembayaran diterima
                        </button>
                    </form>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-8 text-center text-xs text-slate-500 xl:col-span-2">
                    Tidak ada tagihan servis atau transaksi kasir yang menunggu pembayaran.
                </p>
            @endforelse
        </div>
    </section>

    <x-slot:scripts>
        <script>
            (() => {
                const searchInput = document.getElementById('kasir-search');
                if (searchInput) {
                    const items = Array.from(document.querySelectorAll('[data-catalog-item]'));
                    searchInput.addEventListener('input', () => {
                        const query = searchInput.value.trim().toLowerCase();
                        items.forEach((item) => {
                            const text = item.dataset.searchText || '';
                            item.hidden = query !== '' && !text.includes(query);
                        });
                    });
                }

                const method = document.getElementById('payment-method');
                const customer = document.getElementById('checkout-customer');
                const vehicle = document.getElementById('checkout-vehicle');
                const odometer = document.getElementById('checkout-odometer');
                const amount = document.getElementById('amount-paid');
                const amountField = document.getElementById('amount-paid-field');
                const bankField = document.getElementById('bank-code-field');
                const bank = document.getElementById('bank-code');
                const help = document.getElementById('payment-help');
                const submit = document.getElementById('checkout-submit');

                const updatePaymentFields = () => {
                    const isQris = method.value === 'qris';
                    const isTransfer = method.value === 'transfer';
                    const isDeferred = ['qris', 'va_bca', 'va_bri', 'va_bni', 'va_mandiri', 'ewallet'].includes(method.value);
                    amountField.hidden = isDeferred;
                    amount.disabled = isDeferred;
                    amount.required = !isDeferred;
                    bankField.hidden = !isTransfer;
                    bank.disabled = !isTransfer;
                    bank.required = isTransfer;
                    submit.textContent = isDeferred
                        ? 'Proses Pembayaran / Buka Halaman Bayar'
                        : 'Simpan & Catat Pembayaran';
                    help.textContent = isQris
                            ? 'Invoice QRIS akan menunggu konfirmasi pembayaran.'
                        : method.value.startsWith('va_')
                                ? 'Invoice akan menunggu pembayaran; nomor Virtual Account tersedia di halaman tagihan.'
                            : method.value === 'ewallet'
                                    ? 'Invoice e-wallet menunggu konfirmasi dari penyedia pembayaran.'
                                : isTransfer
                                    ? 'Pilih bank dan catat pembayaran setelah transfer terverifikasi oleh kasir.'
                                    : 'Total dihitung ulang dari katalog. Pembayaran tunai dapat menyertakan uang kembalian.';
                };

                const filterVehicles = () => {
                    const customerId = customer.value;
                    Array.from(vehicle.options).forEach((option) => {
                        if (!option.value) {
                            option.hidden = false;
                            return;
                        }
                        option.hidden = customerId === '' || option.dataset.customerId !== customerId;
                    });
                    if (vehicle.selectedOptions[0]?.hidden) {
                        vehicle.value = '';
                        odometer.value = '';
                    }
                };
                customer.addEventListener('change', filterVehicles);
                vehicle.addEventListener('change', () => {
                    const selected = vehicle.selectedOptions[0];
                    odometer.value = selected?.value ? selected.dataset.odometer : '';
                });
                filterVehicles();

                method.addEventListener('change', updatePaymentFields);
                updatePaymentFields();
            })();
        </script>
    </x-slot:scripts>
</x-tenant-layout>
