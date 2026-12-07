<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang {{ $tenant->getAttribute('tenant_name') }} - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    @php
        $selectedItems = $items->filter(fn ($item) => $item->selected && $item->can_select);
        $selectedTotal = $selectedItems->sum('line_total');
        $fulfillmentModes = $tenant->getAttribute('fulfillment_modes') ?? [];
        $fulfillmentFees = $tenant->getAttribute('fulfillment_fees') ?? [];
        $pickupFee = (float) ($fulfillmentFees['pickup'] ?? 0);
    @endphp

    <header class="border-b border-slate-200 bg-white px-4 py-4 sm:px-6 shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
            <div>
                <a href="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="inline-flex rounded-lg border border-[#3F3F46] bg-[#27272A] px-3 py-1.5 text-xs text-zinc-300 hover:!text-white">← Kembali ke katalog</a>
                <h1 class="mt-1 text-base font-bold text-slate-900">Keranjang Bengkel</h1>
                <p class="mt-1 text-xs text-slate-500">{{ $tenant->getAttribute('tenant_name') }} · {{ $cartItemCount }} barang</p>
            </div>
            <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="rounded-lg border border-[#3F3F46] bg-[#27272A] px-3 py-2 text-xs text-zinc-300 transition hover:border-[#52525B] hover:!text-white">Detail bengkel</a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
        @endif

        @if ($items->isEmpty())
            <section class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-12 text-center">
                <h2 class="text-sm font-semibold text-slate-900">Keranjang bengkel ini masih kosong</h2>
                <p class="mt-2 text-xs text-slate-500">Tambahkan sparepart dari katalog untuk mulai berbelanja.</p>
                <a href="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="mt-5 inline-flex rounded-lg bg-amber-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-amber-700">Lihat katalog</a>
            </section>
        @else
            <form id="cart-selection" method="POST" action="{{ route('user.bengkel.keranjang.selection', ['id' => $tenant->getTenantKey()]) }}">
                @csrf
            </form>

            <section class="space-y-3">
                @foreach ($items as $item)
                    <article class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[auto_1fr_auto] sm:items-center sm:p-5">
                        <label class="flex items-center gap-3 text-xs text-slate-600">
                            <input type="checkbox" name="selected[]" value="{{ $item->id }}" form="cart-selection" @checked($item->selected) @disabled(! $item->can_select) class="h-4 w-4 rounded border-slate-300 bg-white text-amber-600 focus:ring-amber-500 disabled:opacity-40">
                            <span class="sr-only">Pilih {{ $item->name }}</span>
                        </label>
                        <div class="min-w-0">
                            <h2 class="break-words text-sm font-semibold text-slate-900">{{ $item->name }}</h2>
                            <p class="mt-1 text-[10px] text-slate-500">{{ $item->sku ?: 'Sparepart' }} · Stok tersedia {{ number_format($item->available_stock, 0, ',', '.') }}</p>
                            <p class="mt-2 text-xs font-semibold text-amber-700">Rp {{ number_format($item->price, 0, ',', '.') }} / item</p>
                            @unless ($item->can_select)
                                <p class="mt-2 text-[10px] text-amber-700">Stok berubah atau barang tidak aktif. Hapus barang ini atau kurangi jumlah sebelum checkout.</p>
                            @endunless
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                            <form method="POST" action="{{ route('user.bengkel.keranjang.quantity', ['id' => $tenant->getTenantKey(), 'partId' => $item->id]) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delta" value="-1">
                                <button type="submit" aria-label="Kurangi jumlah" @disabled($item->quantity <= 1) class="h-8 w-8 rounded-lg border border-slate-200 text-slate-900 hover:border-amber-500 disabled:cursor-not-allowed disabled:opacity-40">−</button>
                            </form>
                            <span class="min-w-7 text-center text-xs font-semibold text-slate-900">{{ $item->quantity }}</span>
                            <form method="POST" action="{{ route('user.bengkel.keranjang.quantity', ['id' => $tenant->getTenantKey(), 'partId' => $item->id]) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delta" value="1">
                                <button type="submit" aria-label="Tambah jumlah" class="h-8 w-8 rounded-lg border border-slate-200 text-slate-900 hover:border-amber-500">+</button>
                            </form>
                            <span class="ml-1 min-w-28 text-right text-xs font-bold text-slate-900">Rp {{ number_format($item->line_total, 0, ',', '.') }}</span>
                            <form method="POST" action="{{ route('user.bengkel.keranjang.remove', ['id' => $tenant->getTenantKey(), 'partId' => $item->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-2 py-2 text-[10px] font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <button type="submit" form="cart-selection" class="w-fit rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-900 transition hover:border-amber-500">Simpan pilihan barang</button>
                <p class="text-xs text-slate-500">Subtotal barang terpilih: <span class="ml-1 font-bold text-slate-900">Rp {{ number_format($selectedTotal, 0, ',', '.') }}</span></p>
            </div>

            @if ($selectedItems->isNotEmpty())
                <form method="POST" action="{{ route('user.bengkel.pesanan.store', ['id' => $tenant->getTenantKey()]) }}" class="space-y-4 rounded-2xl border border-amber-500/20 bg-white p-5 shadow-sm sm:p-6">
                    @csrf
                    <input type="hidden" name="cart_checkout" value="1">
                    @foreach ($selectedItems as $index => $item)
                        <input type="hidden" name="items[{{ $index }}][part_id]" value="{{ $item->id }}">
                        <input type="hidden" name="items[{{ $index }}][quantity]" value="{{ $item->quantity }}">
                    @endforeach

                    <h2 class="text-sm font-bold text-slate-900">Checkout bengkel</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="space-y-2 text-xs text-slate-600">
                            <span>Metode pembayaran</span>
                            <select name="payment_method" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 focus:border-amber-500 focus:outline-none">
                                <option value="qris">QRIS</option>
                                <option value="va_bca">Virtual Account</option>
                                <option value="cash">Bayar di Toko</option>
                            </select>
                        </label>
                        <label class="space-y-2 text-xs text-slate-600">
                            <span>Cara menerima pesanan</span>
                            <select id="fulfillment-method" name="fulfillment_method" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 focus:border-amber-500 focus:outline-none">
                                <option value="pickup">Ambil di bengkel</option>
                                @if (in_array('delivery', $fulfillmentModes, true))
                                    <option value="delivery">Diantar bengkel</option>
                                @endif
                                @if (in_array('shipping', $fulfillmentModes, true))
                                    <option value="shipping">Dikirim paket</option>
                                @endif
                            </select>
                        </label>
                    </div>
                    <label id="delivery-address-field" class="hidden space-y-2 text-xs text-slate-600">
                        <span>Alamat pengantaran</span>
                        <textarea id="delivery-address" name="delivery_address" rows="2" maxlength="2000" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 focus:border-amber-500 focus:outline-none">{{ old('delivery_address') }}</textarea>
                    </label>
                    <label class="block space-y-2 text-xs text-slate-600">
                        <span>Catatan untuk bengkel (opsional)</span>
                        <textarea name="customer_note" rows="2" maxlength="1000" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-slate-900 focus:border-amber-500 focus:outline-none">{{ old('customer_note') }}</textarea>
                    </label>
                    <div class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1 text-xs text-slate-500">
                            <p>Subtotal barang: <span class="font-semibold text-slate-900">Rp {{ number_format($selectedTotal, 0, ',', '.') }}</span></p>
                            <p>Biaya pemenuhan: <span id="fulfillment-fee-total" class="font-semibold text-slate-900">Rp {{ number_format($pickupFee, 0, ',', '.') }}</span></p>
                            <p class="border-t border-slate-200 pt-2 text-sm font-bold text-slate-900">Estimasi total: <span id="checkout-total">Rp {{ number_format($selectedTotal + $pickupFee, 0, ',', '.') }}</span></p>
                        </div>
                        <button type="submit" class="rounded-xl bg-amber-600 px-5 py-3 text-xs font-bold text-white transition hover:bg-amber-700">Buat Pesanan &amp; Bayar</button>
                    </div>
                </form>
            @else
                <p class="rounded-xl border border-amber-500/20 bg-amber-50 p-4 text-xs text-amber-700">Pilih minimal satu barang dengan stok tersedia, lalu simpan pilihan untuk checkout.</p>
            @endif
        @endif
    </main>

    <script>
        const fulfillmentMethod = document.getElementById('fulfillment-method');
        const addressField = document.getElementById('delivery-address-field');
        const addressInput = document.getElementById('delivery-address');
        const fulfillmentFees = @json($fulfillmentFees);
        const selectedSubtotal = @json($selectedTotal);
        const currencyFormatter = new Intl.NumberFormat('id-ID');

        function updateAddressField() {
            const requiresAddress = ['delivery', 'shipping'].includes(fulfillmentMethod.value);
            addressField.classList.toggle('hidden', !requiresAddress);
            addressInput.required = requiresAddress;
            const fee = Number(fulfillmentFees[fulfillmentMethod.value] || 0);
            document.getElementById('fulfillment-fee-total').textContent = `Rp ${currencyFormatter.format(fee)}`;
            document.getElementById('checkout-total').textContent = `Rp ${currencyFormatter.format(selectedSubtotal + fee)}`;
        }

        if (fulfillmentMethod) {
            fulfillmentMethod.addEventListener('change', updateAddressField);
            updateAddressField();
        }
    </script>
</body>
</html>
