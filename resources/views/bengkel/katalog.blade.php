<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog {{ $tenant->getAttribute('tenant_name') }} - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <header class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50 px-4 py-4 backdrop-blur sm:px-6">
        <div class="mx-auto flex max-w-6xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('user.menu') }}" class="inline-flex rounded-lg border border-[#3F3F46] bg-[#27272A] px-3 py-1.5 text-xs text-zinc-300 hover:!text-white">← Kembali ke daftar bengkel</a>
                <h1 class="mt-1 truncate text-base font-bold text-slate-900">{{ $tenant->getAttribute('tenant_name') }}</h1>
                <p class="mt-1 text-xs text-slate-500">{{ $tenant->getAttribute('address') ?: 'Alamat belum dicantumkan' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="inline-flex w-fit rounded-lg border border-[#3F3F46] bg-[#27272A] px-3 py-2 text-xs text-zinc-300 transition hover:border-[#52525B] hover:!text-white">Detail & Booking Servis</a>
                @auth
                    <a href="{{ route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()]) }}" class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-amber-700">
                        Keranjang <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $cartItemCount }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Katalog Sparepart</h2>
                <p class="mt-1 text-xs text-slate-500">Pilih barang yang tersedia dari bengkel ini.</p>
            </div>
            <form method="GET" action="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="flex w-full gap-2 sm:max-w-sm">
                <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Cari nama, SKU, atau kategori"
                    class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 placeholder-slate-500 focus:border-amber-500 focus:outline-none">
                <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-medium text-white hover:bg-amber-700">Cari</button>
            </form>
        </section>

        @if (session('success'))
            <p role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">{{ $errors->first() }}</p>
        @endif

        @if ($parts->isNotEmpty())
            <section class="grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($parts as $part)
                    <article class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div>
                            @if ($part->imageUrl)
                                <img src="{{ $part->imageUrl }}" alt="Foto {{ $part->name }}" loading="lazy" class="mb-4 aspect-square w-full rounded-xl border border-slate-200 bg-slate-50 object-cover">
                            @else
                                <img src="{{ asset('images/automotive-fallback.svg') }}" alt="Ilustrasi produk {{ $part->name }}" loading="lazy" class="mb-4 aspect-square w-full rounded-xl border border-slate-200 bg-zinc-100 object-contain p-4">
                            @endif
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="break-words text-lg font-semibold text-slate-900">{{ $part->name }}</h3>
                                    <p class="mt-1 text-[10px] font-mono text-slate-500">{{ $part->sku }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-green-50 px-2 py-1 text-[10px] font-medium text-green-700">Tersedia {{ number_format($part->available_stock, 0, ',', '.') }}</span>
                            </div>
                            @if ($part->category)
                                <p class="mt-3 text-[11px] text-slate-500">{{ $part->category }}</p>
                            @endif
                            <p class="mt-4 text-base font-bold text-amber-700">Rp {{ number_format($part->price, 0, ',', '.') }}</p>
                        </div>
                        @auth
                            <form method="POST" action="{{ route('user.bengkel.keranjang.add', ['id' => $tenant->getTenantKey()]) }}" class="grid grid-cols-2 gap-2 border-t border-slate-200 pt-4">
                                @csrf
                                <input type="hidden" name="part_id" value="{{ $part->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="buy_now" value="0" class="rounded-xl border border-[#18181B] bg-white px-5 py-2.5 text-sm font-semibold text-[#18181B] transition hover:bg-[#F4F4F5]">+ Keranjang</button>
                                <button type="submit" name="buy_now" value="1" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">Beli Sekarang</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-center text-[11px] font-semibold text-slate-900 transition hover:border-amber-500">Masuk untuk membeli</a>
                        @endauth
                    </article>
                @endforeach
            </section>
            @guest
                <p class="rounded-xl border border-amber-500/20 bg-white px-4 py-4 text-center text-xs text-slate-600">
                    <a href="{{ route('login') }}" class="font-semibold text-amber-700 hover:text-amber-700">Masuk atau daftar</a>
                    untuk menggunakan keranjang dan checkout.
                </p>
            @endguest
        @else
            <div class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-12 text-center">
                <p class="text-sm font-semibold text-slate-900">{{ $search ? 'Sparepart tidak ditemukan.' : 'Belum ada sparepart tersedia.' }}</p>
                <p class="mt-2 text-xs text-slate-500">{{ $search ? 'Coba kata kunci lain.' : 'Bengkel belum mempublikasikan sparepart dengan stok tersedia.' }}</p>
            </div>
        @endif

        @if ($parts->hasPages())
            <div>{{ $parts->links() }}</div>
        @endif
    </main>

</body>
</html>
