<x-tenant-layout
    title="Pengaturan Katalog & Pesanan - AMAHAY"
    headerTitle="Pengaturan Katalog & Pesanan"
    :headerSubtitle="$tenant->getAttribute('tenant_name')"
>
    <form method="POST" action="{{ route('owner.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Identitas Bengkel &amp; Owner</h2>
                <p class="mt-1 text-xs text-slate-500">Biodata yang tersinkron dengan direktori dan akun Owner.</p>
            </div>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Nama Bengkel</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Paket Langganan</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ ucfirst((string) $tenant->getAttribute('package')) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Nama Pemilik</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ auth()->user()->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Email Owner</dt>
                    <dd class="mt-1 break-all font-semibold text-slate-900">{{ auth()->user()->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">No. Telepon / WhatsApp</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $tenant->getAttribute('phone') }}</dd>
                </div>
            </dl>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Alamat Bengkel</h2>
                <p class="mt-1 text-xs text-slate-500">Alamat ditampilkan pada direktori bengkel dan halaman katalog konsumen.</p>
            </div>
            <label for="address" class="block space-y-2 text-xs text-slate-600">
                <span>Alamat lengkap</span>
                <textarea id="address" name="address" rows="3" maxlength="2000" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">{{ old('address', $tenant->getAttribute('address')) }}</textarea>
            </label>
            <label for="city" class="block space-y-2 text-xs text-slate-600 sm:max-w-xl">
                <span>Kota / Kabupaten</span>
                <input id="city" name="city" value="{{ old('city', $tenant->getAttribute('city')) }}" maxlength="120" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
            </label>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Foto Bengkel</h2>
                <p class="mt-1 text-xs text-slate-500">Unggah banner bengkel untuk ditampilkan pada halaman konsumen (maksimal 2 MB).</p>
            </div>
            <img src="{{ $bannerUrl ?: asset('images/automotive-fallback.svg') }}" alt="Banner {{ $tenant->getAttribute('tenant_name') }}" class="h-40 w-full rounded-xl sm:max-w-2xl {{ $bannerUrl ? 'object-cover' : 'bg-zinc-100 object-contain p-4' }}">
            <label for="banner" class="block space-y-2 text-xs text-slate-600">
                <span>Ganti foto bengkel</span>
                <input id="banner" name="banner" type="file" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 sm:max-w-xl">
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
                            <input type="checkbox" name="payment_methods[]" value="{{ $key }}" @checked($isSelected) class="rounded border-slate-300 bg-white text-blue-600 focus:ring-blue-500">
                            {{ $label }}
                        </label>
                        <label class="block space-y-1.5 text-[11px] text-slate-500">
                            <span>Instruksi untuk konsumen</span>
                            <textarea name="payment_instructions[{{ $key }}]" rows="2" maxlength="500" placeholder="Contoh: transfer ke rekening atas nama bengkel"
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">{{ old("payment_instructions.{$key}", $savedMethod['instructions'] ?? '') }}</textarea>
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
                        <input type="checkbox" name="fulfillment_modes[]" value="{{ $key }}" @checked(in_array($key, old('fulfillment_modes', $fulfillmentModes), true)) class="rounded border-slate-300 bg-white text-blue-600 focus:ring-blue-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block space-y-1.5 text-xs text-slate-500">
                    <span>Biaya antar bengkel (Rp)</span>
                    <input type="number" name="fulfillment_fees[delivery]" min="0" max="100000000" step="1" value="{{ old('fulfillment_fees.delivery', $fulfillmentFees['delivery'] ?? 0) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                </label>
                <label class="block space-y-1.5 text-xs text-slate-500">
                    <span>Biaya kirim paket (Rp)</span>
                    <input type="number" name="fulfillment_fees[shipping]" min="0" max="100000000" step="1" value="{{ old('fulfillment_fees.shipping', $fulfillmentFees['shipping'] ?? 0) }}" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 focus:border-blue-500 focus:outline-none">
                </label>
            </div>
        </section>

        <button type="submit" class="w-full rounded-xl bg-blue-600 px-5 py-3 text-xs font-semibold text-white transition hover:bg-blue-700 sm:w-auto">Simpan Pengaturan</button>
    </form>
</x-tenant-layout>
