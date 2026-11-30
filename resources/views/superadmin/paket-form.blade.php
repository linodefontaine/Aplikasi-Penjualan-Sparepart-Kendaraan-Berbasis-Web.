<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $plan ? 'Edit Paket' : 'Daftarkan Paket' }} - AMAHAY Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <main class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
        <a href="{{ route('superadmin.paket') }}" class="text-xs text-emerald-700 hover:text-emerald-700">← Kembali ke Manajemen Paket</a>
        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="text-lg font-bold text-slate-900">{{ $plan ? 'Edit Paket '.$plan->name : 'Daftarkan Paket Baru' }}</h1>
            <p class="mt-1 text-xs text-slate-500">Harga dan fitur disimpan di database pusat dan langsung dipakai pada pendaftaran tenant.</p>

            @if ($errors->any())
                <p role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ $plan ? route('superadmin.paket.update', ['slug' => $plan->slug]) : route('superadmin.paket.store') }}" class="mt-6 space-y-5">
                @csrf
                @if ($plan)
                    @method('PATCH')
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="space-y-2 text-xs text-slate-600">
                        <span>Nama paket</span>
                        <input name="name" value="{{ old('name', $plan?->name) }}" maxlength="100" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-900">
                    </label>
                    <label class="space-y-2 text-xs text-slate-600">
                        <span>Kode / slug</span>
                        <input name="slug" value="{{ old('slug', $plan?->slug) }}" maxlength="80" pattern="[A-Za-z0-9_-]+" required @if ($inUse) readonly @endif class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-900 read-only:opacity-60">
                        @if ($inUse)
                            <span class="block text-[10px] text-amber-700">Kode dikunci karena paket sudah digunakan tenant.</span>
                        @endif
                    </label>
                    <label class="space-y-2 text-xs text-slate-600">
                        <span>Harga bulanan (Rp)</span>
                        <input type="number" name="monthly_price" value="{{ old('monthly_price', $plan?->monthly_price) }}" min="0" max="1000000000" step="1" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-900">
                    </label>
                    <label class="space-y-2 text-xs text-slate-600">
                        <span>Limit kasir <span class="text-slate-500">(kosong = tanpa batas)</span></span>
                        <input type="number" name="cashier_limit" value="{{ old('cashier_limit', $plan?->cashier_limit) }}" min="0" max="1000000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-900">
                    </label>
                    <label class="space-y-2 text-xs text-slate-600 sm:col-span-2">
                        <span>Limit mekanik <span class="text-slate-500">(kosong = tanpa batas)</span></span>
                        <input type="number" name="mechanic_limit" value="{{ old('mechanic_limit', $plan?->mechanic_limit) }}" min="0" max="1000000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-900">
                    </label>
                </div>

                <label class="block space-y-2 text-xs text-slate-600">
                    <span>Daftar fitur / benefit <span class="text-slate-500">(satu benefit per baris)</span></span>
                    <textarea name="benefits" rows="6" maxlength="5000" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-900">{{ old('benefits', implode("\n", $plan?->benefits ?? [])) }}</textarea>
                </label>

                <div class="flex flex-wrap gap-5 text-xs text-slate-600">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan?->is_active ?? true)) class="rounded border-slate-300 bg-slate-50 text-emerald-600">
                        Paket aktif untuk pendaftaran baru
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="is_recommended" value="1" @checked(old('is_recommended', $plan?->is_recommended ?? false)) class="rounded border-slate-300 bg-slate-50 text-emerald-600">
                        Tandai sebagai rekomendasi
                    </label>
                </div>

                <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5">
                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                        {{ $plan ? 'Simpan Perubahan' : 'Simpan Paket' }}
                    </button>
                    <a href="{{ route('superadmin.paket') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-medium text-slate-600 hover:text-slate-900">Batal</a>
                </div>
            </form>

            @if ($plan && ! $inUse)
                <form method="POST" action="{{ route('superadmin.paket.destroy', ['slug' => $plan->slug]) }}" class="mt-6 border-t border-slate-200 pt-5" onsubmit="return confirm('Hapus paket ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-red-500/40 px-4 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Hapus Paket</button>
                </form>
            @endif
        </section>
    </main>
</body>
</html>
