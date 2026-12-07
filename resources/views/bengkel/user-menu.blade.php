<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Bengkel - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex flex-col justify-between">

    <div>
        <!-- Navbar Atas -->
        <header class="border-b border-slate-200 bg-slate-50 backdrop-blur sticky top-0 z-50 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 sm:gap-8 min-w-0">
                <!-- Logo -->
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-amber-600 rounded-lg flex items-center justify-center shadow-sm shadow-blue-600/30">
                        <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <span class="text-base sm:text-lg font-bold tracking-wider text-slate-900">AMAHAY</span>
                </div>
                <!-- Menu Navigasi -->
                <nav class="hidden md:flex items-center space-x-6 text-xs text-zinc-300">
                    <a href="{{ auth()->check() ? route('user.menu') : route('public.bengkel') }}" class="!text-[#DC2626] hover:!text-[#EF4444] font-medium">Cari Bengkel</a>
                    @auth
                        <a href="{{ route('user.cek.servis') }}" class="text-zinc-300 hover:!text-white transition">Cek Status Servis</a>
                        <a href="{{ route('user.pengingat') }}" class="text-zinc-300 hover:!text-white transition">Pengingat Servis Saya</a>
                        <a href="{{ route('user.promo') }}" class="text-zinc-300 hover:!text-white transition">Promo</a>
                        <a href="{{ route('user.riwayat') }}" class="text-zinc-300 hover:!text-white transition">Riwayat</a>
                    @endauth
                </nav>
            </div>

            <!-- User Profile dengan Dropdown Klik -->
            <div class="relative">
                @auth
                <!-- Tombol Profile -->
                <button onclick="toggleDropdown()" 
                    class="flex items-center gap-2 rounded-full border border-[#3F3F46] bg-[#27272A] px-3 py-1.5 text-sm !text-white cursor-pointer transition hover:bg-[#3F3F46] hover:!text-white focus:outline-none">
                    <div class="w-6 h-6 bg-[#DC2626] rounded-full flex items-center justify-center font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <span class="max-w-[25vw] sm:max-w-none truncate text-sm font-medium !text-white">{{ auth()->user()->name }}</span>
                    <svg class="w-3 h-3 text-[#A1A1AA]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <!-- Kotak Menu Dropdown (Awalnya tersembunyi dengan class 'hidden') -->
                <div id="profile-dropdown" class="absolute right-0 mt-2 w-56 rounded-2xl border border-[#E4E4E7] bg-white py-2 text-sm text-[#18181B] shadow-lg hidden z-50">
                    <div class="px-4 py-2 border-b border-slate-200">
                        <p class="font-bold text-[#18181B]">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-[#71717A]">{{ auth()->user()->phone ?: auth()->user()->email }}</p>
                    </div>
                    <a href="{{ route('user.profil.edit') }}" class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">⚙️ Edit Profil & Motor</a>
                    <a href="{{ route('user.riwayat') }}" class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">📜 Riwayat Servis Saya</a>
                    <a href="{{ route('user.pengingat') }}" class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">🔔 Pengingat Servis Saya</a>
                    <div class="border-t border-slate-200 my-1"></div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="block w-full text-left px-4 py-2 text-red-700 hover:bg-red-50 transition font-medium">🚪 Keluar (Logout)</button>
                    </form>
                </div>
                @else
                    <a href="{{ route('login') }}" class="rounded-full bg-amber-600 px-4 py-2 text-xs font-medium text-white hover:bg-amber-700">Masuk / Daftar</a>
                @endauth
            </div>
        </header>

        <nav class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 px-4 py-2 text-xs text-slate-500">
            <a href="{{ auth()->check() ? route('user.menu') : route('public.bengkel') }}" class="shrink-0 rounded-lg bg-white px-3 py-2 !text-[#DC2626] hover:!text-[#EF4444]">Cari Bengkel</a>
            @auth
                <a href="{{ route('user.cek.servis') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Cek Status Servis</a>
                <a href="{{ route('user.pengingat') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Pengingat Servis Saya</a>
                <a href="{{ route('user.promo') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Promo</a>
                <a href="{{ route('user.riwayat') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Riwayat</a>
            @endauth
        </nav>

        <!-- Hero Search Section -->
        <section class="max-w-5xl mx-auto px-4 sm:px-6 py-10 sm:py-16 text-center">
            <h1 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">Temukan Bengkel Terbaik di Sekitar Anda</h1>
            <p class="text-xs text-slate-500 mb-8">Temukan servis panggilan, lokasi bengkel, paket promo, dan sparepart motor</p>
            
            <!-- Search Bar -->
            @php
                $directoryRoute = auth()->check() ? 'user.menu' : 'public.bengkel';
            @endphp
            <form action="{{ route($directoryRoute) }}" method="GET" class="max-w-xl mx-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2 bg-white border border-slate-200 rounded-2xl p-1.5 shadow-xl">
                @if ($filter !== '')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama bengkel atau domain..."
                    aria-label="Cari nama bengkel atau domain"
                    class="w-full min-w-0 bg-transparent px-4 py-2.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none">
                <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-xl text-xs font-medium transition shadow-md shadow-blue-600/30">
                    Cari
                </button>
            </form>

            <!-- Quick Filter Badges -->
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3 text-xs text-slate-500">
                @foreach ($filterLabels as $filterKey => $filterLabel)
                    @php
                        $filterIcon = match ($filterKey) {
                            'terdekat' => '🔧',
                            'ganti-oli' => '⚡',
                            'servis-besar' => '🛠️',
                            'booking' => '🛵',
                            'stok-sparepart' => '📦',
                        };
                        $isFilterActive = $filter === $filterKey;
                    @endphp
                    <a href="{{ route($directoryRoute, ['search' => $search !== '' ? $search : null, 'filter' => $filterKey]) }}"
                        @if ($isFilterActive) aria-current="true" @endif
                        class="{{ $isFilterActive ? 'border-amber-500 bg-amber-600/20 text-amber-700' : 'border-slate-200 bg-white text-slate-500 hover:border-amber-500 hover:text-slate-900' }} rounded-lg border px-3.5 py-1.5 transition">
                        {{ $filterIcon }} {{ $filterLabel }}
                    </a>
                @endforeach
                <a href="{{ route($directoryRoute, ['search' => $search !== '' ? $search : null]) }}"
                    @if ($filter === '') aria-current="true" @endif
                    class="{{ $filter === '' ? 'border-amber-500 bg-amber-600/20 text-amber-700' : 'border-slate-200 bg-white text-slate-500 hover:border-amber-500 hover:text-slate-900' }} rounded-lg border px-3.5 py-1.5 transition">
                    Semua
                </a>
            </div>

            <div class="mt-8 rounded-2xl border border-amber-500/20 bg-white p-5 text-left shadow-sm sm:flex sm:items-center sm:justify-between sm:gap-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Punya bengkel?</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        @guest
                            Masuk atau daftar sebagai pemilik untuk mengelola bengkel di AMAHAY.
                        @elseif (auth()->user()->role === 'Owner' && $accountTenant?->isActive())
                            Akun utama Anda sudah terhubung dengan tenant bengkel.
                        @elseif (auth()->user()->role === 'Owner')
                            Akses tenant bengkel Anda sedang dinonaktifkan atau diblokir. Hubungi administrator platform.
                        @else
                            Login ke akun tenant atau daftarkan bengkel menggunakan akun utama Anda.
                        @endif
                    </p>
                </div>
                <div class="mt-4 flex w-full flex-col gap-2 sm:mt-0 sm:w-auto sm:flex-row">
                    @guest
                        <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-medium text-white transition hover:bg-amber-700 sm:w-auto">
                            Masuk / Daftar
                        </a>
                    @elseif (auth()->user()->role === 'Owner' && $accountTenant?->isActive())
                        <a href="{{ route('owner.home') }}" class="inline-flex w-full items-center justify-center rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-medium text-white transition hover:bg-amber-700 sm:w-auto">
                            Masuk ke Dashboard Tenant
                        </a>
                    @elseif (auth()->user()->role === 'Owner')
                        <span class="inline-flex w-full items-center justify-center rounded-xl border border-red-200 px-5 py-2.5 text-center text-xs font-medium text-red-700 sm:w-auto">
                            Tenant tidak aktif
                        </span>
                    @else
                        <a href="{{ route('tenant.login') }}" class="inline-flex w-full items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-medium text-slate-900 transition hover:border-amber-500 hover:text-slate-900 sm:w-auto">
                            Login Tenant
                        </a>
                        <a href="{{ route('tenant.create') }}" class="inline-flex w-full items-center justify-center rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-medium text-white transition hover:bg-amber-700 sm:w-auto">
                            Daftarkan Bengkel
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @auth
            @include('bengkel.partials.service-reminders')
        @endauth

        <!-- Rekomendasi Terdekat -->
        <section class="max-w-6xl mx-auto px-4 sm:px-6 pb-12 sm:pb-20">
            <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-bold text-slate-900">Bengkel Terdaftar</h2>
                <p class="text-xs text-slate-500">{{ $tenants->total() }} bengkel</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                @forelse ($tenants as $tenant)
                    @php
                        $tenantPhone = $tenant->getAttribute('phone');
                        $tenantDomain = $tenant->domains->first()?->domain;
                    @endphp
                    <article class="relative bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-5">
                        <div>
                            @php
                                $bannerUrl = $tenant->getAttribute('banner_url');
                            @endphp
                            <img src="{{ $bannerUrl ?: asset('images/automotive-fallback.svg') }}"
                                alt="Foto {{ $tenant->getAttribute('tenant_name') }}"
                                loading="lazy"
                                class="mb-4 h-40 w-full rounded-xl {{ $bannerUrl ? 'object-cover' : 'bg-zinc-100 object-contain p-4' }}">
                            <div class="text-[10px] text-slate-500 mb-2">
                                Paket {{ ucfirst((string) $tenant->getAttribute('package')) }}
                            </div>
                            <h3 class="text-lg font-semibold text-slate-900 mb-3 break-words">
                                <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="after:absolute after:inset-0 after:content-[''] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                    {{ $tenant->getAttribute('tenant_name') }}
                                </a>
                            </h3>
                            <div class="space-y-2 text-xs text-slate-500">
                                @if ($tenantDomain)
                                    <p class="break-all">🌐 {{ $tenantDomain }}</p>
                                @endif
                                @if ($tenantPhone)
                                    <p>📞 {{ $tenantPhone }}</p>
                                @endif
                                @if ($tenant->getAttribute('address') || $tenant->getAttribute('city'))
                                    <p class="break-words">📍 {{ $tenant->getAttribute('address') }}{{ $tenant->getAttribute('city') ? ', '.$tenant->getAttribute('city') : '' }}</p>
                                @endif
                                @if ($tenant->owner)
                                    <p>👤 {{ $tenant->owner->name }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="relative z-10 flex flex-col gap-2">
                            <a href="{{ route('user.bengkel.detail', ['id' => $tenant->getTenantKey()]) }}" class="block w-full text-center bg-amber-600 hover:bg-amber-700 text-white font-semibold py-2.5 rounded-xl text-sm transition duration-200">
                                Booking & Detail Bengkel
                            </a>
                            <a href="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="block w-full text-center bg-white hover:bg-slate-100 text-slate-900 font-semibold py-2.5 rounded-xl text-sm transition duration-200 border border-slate-900">
                                Beli Sparepart
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-900">
                            {{ $search ? 'Bengkel tidak ditemukan.' : ($filter ? 'Belum ada bengkel yang sesuai filter '.$filterLabels[$filter].'.' : 'Belum ada bengkel yang terdaftar.') }}
                        </p>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ $search ? 'Coba kata kunci lain.' : 'Bengkel baru akan muncul di sini setelah mendaftar.' }}
                        </p>
                        @if (! $search)
                            <a href="{{ route('tenant.create') }}" class="mt-5 inline-flex rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-amber-700">
                                Daftarkan Bengkel
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($tenants->hasPages())
                <div class="mt-6">{{ $tenants->links() }}</div>
            @endif
        </section>
    </div>

    <!-- Footer -->
    <footer class="border-t border-slate-200 py-4 px-4 sm:px-6 text-center text-[11px] text-slate-500 flex flex-col sm:flex-row gap-2 sm:justify-between max-w-6xl mx-auto w-full">
        <span>© AMAHAY {{ now()->year }}</span>
        <span>SaaS Manajemen Bengkel & Konsumen Portal</span>
    </footer>

    <!-- Script untuk Toggle Dropdown Klik -->
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('profile-dropdown');
            dropdown?.classList.toggle('hidden');
        }

        // Menutup dropdown jika pengguna mengklik di luar area menu
        window.addEventListener('click', function(e) {
            const dropdown = document.getElementById('profile-dropdown');
            if (!dropdown) {
                return;
            }
            const button = dropdown.previousElementSibling;
            if (!button.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

</body>
</html>