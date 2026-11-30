<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Pesanan - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <header class="border-b border-slate-200 bg-white px-4 py-4 sm:px-6 lg:px-8 shadow-sm">
        <div class="mx-auto flex max-w-5xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-sm font-bold text-slate-900">Pengaturan Katalog & Pesanan</h1>
                <p class="mt-1 text-xs text-slate-500">{{ $tenant->getAttribute('tenant_name') }}</p>
            </div>
            <a href="{{ route('owner.home') }}" class="inline-flex w-fit rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-600 transition hover:border-amber-500 hover:text-slate-900">Kembali ke Dashboard</a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6 sm:py-8">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('owner.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Alamat Bengkel</h2>
                    <p class="mt-1 text-xs text-slate-500">Alamat ditampilkan pada direktori bengkel dan halaman katalog konsumen.</p>
                </div>
                <label for="address" class="block space-y-2 text-xs text-slate-600">
                    <span>Alamat lengkap</span>
                    <textarea id="address" name="address" rows="3" maxlength="2000" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-amber-500 focus:outline-none">{{ old('address', $tenant->getAttribute('address')) }}</textarea>
                </label>
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Metode Pembayaran</h2>
                    <p class="mt-1 text-xs text-slate-500">Pembayaran dilakukan manual. Pesanan baru menunggu konfirmasi Owner/Kasir sebelum stok berkurang.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($paymentOptions as $key => $label)
                        @php
                            $savedMethod = collect($paymentMethods)->firstWhere('key', $key);
                            $isSelected = in_array($key, old('payment_methods', array_column($paymentMethods, 'key')), true);
                        @endphp
                        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-900">
                                <input type="checkbox" name="payment_methods[]" value="{{ $key }}" @checked($isSelected) class="rounded border-slate-300 bg-white text-amber-600 focus:ring-amber-500">
                                {{ $label }}
                            </label>
                            <label class="block space-y-1.5 text-[11px] text-slate-500">
                                <span>Instruksi untuk konsumen</span>
                                <textarea name="payment_instructions[{{ $key }}]" rows="2" maxlength="500" placeholder="Contoh: transfer ke rekening atas nama bengkel"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-amber-500 focus:outline-none">{{ old("payment_instructions.{$key}", $savedMethod['instructions'] ?? '') }}</textarea>
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Cara Pemenuhan Pesanan</h2>
                    <p class="mt-1 text-xs text-slate-500">Pilih opsi yang benar-benar tersedia di bengkel Anda.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($fulfillmentOptions as $key => $label)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-900">
                            <input type="checkbox" name="fulfillment_modes[]" value="{{ $key }}" @checked(in_array($key, old('fulfillment_modes', $fulfillmentModes), true)) class="rounded border-slate-300 bg-white text-amber-600 focus:ring-amber-500">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block space-y-1.5 text-xs text-slate-500">
                        <span>Biaya antar bengkel (Rp)</span>
                        <input type="number" name="fulfillment_fees[delivery]" min="0" max="100000000" step="1" value="{{ old('fulfillment_fees.delivery', $fulfillmentFees['delivery'] ?? 0) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-amber-500 focus:outline-none">
                    </label>
                    <label class="block space-y-1.5 text-xs text-slate-500">
                        <span>Biaya kirim paket (Rp)</span>
                        <input type="number" name="fulfillment_fees[shipping]" min="0" max="100000000" step="1" value="{{ old('fulfillment_fees.shipping', $fulfillmentFees['shipping'] ?? 0) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-amber-500 focus:outline-none">
                    </label>
                </div>
            </section>

            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-3 text-xs font-semibold text-white transition hover:bg-blue-700 sm:w-auto">Simpan Pengaturan</button>
        </form>
    </main>
</body>
</html>
