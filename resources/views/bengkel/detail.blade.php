<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $tenant->getAttribute('tenant_name') }} - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>

<body class="bg-slate-50 text-slate-900 min-h-screen font-sans flex flex-col justify-between">

    <div>
        <!-- Navbar Atas -->
        <header
            class="border-b border-slate-200 bg-slate-50 backdrop-blur sticky top-0 z-50 flex items-center justify-between gap-2 px-4 py-3 sm:px-6 sm:py-4">
            <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                <a href="{{ auth()->check() ? route('user.menu') : route('public.bengkel') }}"
                    class="text-xs bg-[#27272A] border border-[#3F3F46] px-3 py-1.5 rounded-lg text-zinc-300 hover:!text-white transition">
                    ← Kembali ke Pencarian
                </a>
                <span class="text-sm font-bold text-slate-900 hidden md:inline">Detail Bengkel & Booking</span>
            </div>
            <!-- User Profile Pill -->
            <div class="relative">
                @auth
                <button onclick="toggleDropdown()"
                    class="flex max-w-[45vw] shrink-0 items-center gap-2 rounded-full border border-[#3F3F46] bg-[#27272A] px-3 py-1.5 text-sm !text-white cursor-pointer transition hover:bg-[#3F3F46] hover:!text-white focus:outline-none">
                    <div class="w-6 h-6 bg-[#DC2626] rounded-full flex items-center justify-center font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <span class="max-w-[25vw] truncate text-sm font-medium !text-white">{{ auth()->user()->name }}</span>
                    <svg class="w-3 h-3 text-[#A1A1AA]" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <div id="profile-dropdown"
                    class="absolute right-0 mt-2 w-56 rounded-2xl border border-[#E4E4E7] bg-white py-2 text-sm text-[#18181B] shadow-lg hidden z-50">
                    <div class="px-4 py-2 border-b border-slate-200">
                        <p class="font-bold text-[#18181B]">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-[#71717A]">{{ auth()->user()->phone ?: auth()->user()->email }}</p>
                    </div>
                    <a href="{{ route('user.profil.edit') }}"
                        class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">⚙️ Edit
                        Profil & Motor</a>
                    <a href="{{ route('user.riwayat') }}"
                        class="block px-4 py-2 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#18181B] transition">📜 Riwayat
                        Servis Saya</a>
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

        <nav aria-label="Navigasi konsumen" class="md:hidden flex items-center gap-2 overflow-x-auto border-b border-slate-200 px-4 py-2 text-xs text-slate-500">
            <a href="{{ auth()->check() ? route('user.menu') : route('public.bengkel') }}" class="shrink-0 rounded-lg bg-white px-3 py-2 !text-[#DC2626] hover:!text-[#EF4444]">Cari Bengkel</a>
            @auth
                <a href="{{ route('user.cek.servis') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Cek Status</a>
                <a href="{{ route('user.promo') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Promo</a>
                <a href="{{ route('user.riwayat') }}" class="shrink-0 rounded-lg px-3 py-2 hover:bg-white hover:text-slate-900">Riwayat</a>
            @endauth
        </nav>

        <!-- Main Content -->
        <main class="max-w-6xl mx-auto px-4 py-6 sm:px-6 sm:py-8">

            <!-- Header Info Bengkel -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-8 shadow-sm">
                <img src="{{ $bannerUrl ?: asset('images/automotive-fallback.svg') }}" alt="Foto {{ $tenant->getAttribute('tenant_name') }}" class="mb-5 h-40 w-full rounded-xl {{ $bannerUrl ? 'object-cover' : 'bg-zinc-100 object-contain p-4' }}">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <span class="text-[10px] bg-amber-50 text-amber-700 font-semibold px-2.5 py-1 rounded-md">Bengkel Terdaftar</span>
                        <h1 class="text-xl md:text-2xl font-bold text-slate-900 mt-2">{{ $tenant->getAttribute('tenant_name') }}</h1>
                        <p class="text-xs text-slate-500 mt-1">{{ $tenant->domains->first()?->domain ?? 'Informasi domain belum tersedia' }}</p>
                        <div class="mt-3 space-y-1 text-[11px] text-slate-500">
                            @if ($tenant->owner)
                                <p>Pemilik: <span class="text-slate-900">{{ $tenant->owner->name }}</span></p>
                            @endif
                            @if ($tenant->getAttribute('phone'))
                                @php
                                    $tenantPhoneDigits = preg_replace('/\D+/', '', (string) $tenant->getAttribute('phone'));
                                    $whatsappNumber = str_starts_with($tenantPhoneDigits, '0')
                                        ? '62'.substr($tenantPhoneDigits, 1)
                                        : (str_starts_with($tenantPhoneDigits, '62') ? $tenantPhoneDigits : '62'.$tenantPhoneDigits);
                                @endphp
                                <p>Kontak: <a class="text-amber-700 hover:text-amber-700" href="tel:{{ $tenant->getAttribute('phone') }}">{{ $tenant->getAttribute('phone') }}</a></p>
                                <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex rounded-lg bg-green-700 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-green-600">
                                    💬 Hubungi via WhatsApp
                                </a>
                            @endif
                            <p>Paket: <span class="text-slate-900">{{ ucfirst((string) $tenant->getAttribute('package')) }}</span></p>
                            @if ($tenant->getAttribute('address'))
                                <p>Alamat: <span class="text-slate-900">{{ $tenant->getAttribute('address') }}{{ $tenant->getAttribute('city') ? ', '.$tenant->getAttribute('city') : '' }}</span></p>
                            @elseif ($tenant->getAttribute('city'))
                                <p>Kota/Kabupaten: <span class="text-slate-900">{{ $tenant->getAttribute('city') }}</span></p>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="text-xs bg-green-50 text-green-700 font-semibold px-2.5 py-1 rounded">Aktif</span>
                        <a href="#katalog" class="inline-flex rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-amber-700">
                            Belanja Sparepart
                        </a>
                        <a href="#booking" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-900 transition hover:border-amber-500">
                            Booking Servis Bengkel
                        </a>
                        @auth
                            <a href="{{ route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-900 transition hover:border-amber-500">
                                Keranjang <span class="rounded-full bg-amber-600 px-2 py-0.5 text-white">{{ $cartItemCount }}</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>

            <!-- Grid 2 Kolom -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <!-- Kolom Kiri: Layanan & Fasilitas (2 Span) -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- Pilih Paket Servis -->
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                        <h2 class="text-sm font-bold text-slate-900 mb-4">Pilih Jenis Servis / Paket</h2>

                        <div class="space-y-3">
                            @forelse ($services as $service)
                                <label class="flex items-center justify-between gap-3 p-4 bg-white border border-slate-200 rounded-xl cursor-pointer hover:border-amber-500 transition">
                                    <div class="flex items-center space-x-3">
                                        @auth
                                            <input type="radio" name="service_id" value="{{ $service->id }}" form="booking-form" data-price="{{ $service->price }}" class="service-option text-amber-600 focus:ring-amber-500 bg-white border-slate-200" {{ (int) $selectedServiceId === (int) $service->id ? 'checked' : '' }}>
                                        @endauth
                                        <div>
                                            <p class="text-xs font-bold text-slate-900">{{ $service->name }}</p>
                                            @if ($service->description)
                                                <p class="text-[11px] text-slate-500">{{ $service->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-xs font-bold text-amber-700">Rp {{ number_format($service->price, 0, ',', '.') }}</span>
                                </label>
                            @empty
                                <p class="rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-500">Bengkel belum mempublikasikan layanan servis.</p>
                            @endforelse
                        </div>
                    </div>

                    <div id="katalog" class="scroll-mt-24 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Belanja Sparepart</h2>
                                <p class="mt-1 text-[11px] text-slate-500">Belanja tanpa perlu memilih paket servis.</p>
                            </div>
                            <a href="{{ route('user.bengkel.katalog', ['id' => $tenant->getTenantKey()]) }}" class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-amber-700">
                                Lihat Semua & Checkout
                            </a>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3">
                            @forelse ($parts as $part)
                                <article class="flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
                                    <div>
                                        <img src="{{ $part->imageUrl ?: asset('images/automotive-fallback.svg') }}" alt="Foto {{ $part->name }}" loading="lazy" class="aspect-square w-full rounded-xl {{ $part->imageUrl ? 'object-cover' : 'bg-zinc-100 object-contain p-4' }}">
                                        <p class="mt-3 break-words text-lg font-semibold text-slate-900">{{ $part->name }}</p>
                                        <p class="mt-1 text-[10px] text-slate-500">{{ $part->sku }}</p>
                                        <span class="mt-2 inline-flex rounded-lg bg-green-50 px-2 py-1 text-[10px] font-medium text-green-700">Tersedia {{ number_format($part->available_stock, 0, ',', '.') }}</span>
                                        <p class="mt-3 text-sm font-bold text-amber-700">Rp {{ number_format($part->price, 0, ',', '.') }}</p>
                                    </div>
                                    <div class="grid gap-2">
                                        @auth
                                            <form method="POST" action="{{ route('user.bengkel.keranjang.add', ['id' => $tenant->getTenantKey()]) }}" class="grid gap-2">
                                                @csrf
                                                <input type="hidden" name="part_id" value="{{ $part->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" name="buy_now" value="0" class="rounded-xl border border-[#18181B] bg-white px-5 py-2.5 text-sm font-semibold text-[#18181B] transition hover:bg-[#F4F4F5]">+ Keranjang</button>
                                                <button type="submit" name="buy_now" value="1" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700">Beli Langsung</button>
                                            </form>
                                        @else
                                            <a href="{{ route('login') }}" class="rounded-lg border border-slate-200 px-2 py-2 text-center text-[10px] font-semibold text-slate-900 transition hover:border-amber-500">Masuk untuk membeli</a>
                                        @endauth
                                    </div>
                                </article>
                            @empty
                                <p class="py-4 text-xs text-slate-500">Belum ada sparepart yang tersedia.</p>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- Kolom Kanan: Form Booking Cepat (1 Span) -->
                <div class="lg:col-span-1">
                    <div id="booking" class="scroll-mt-24 bg-white border border-slate-200 rounded-2xl p-6 shadow-xl sticky top-24">
                        <h2 class="text-sm font-bold text-slate-900 mb-4">Formulir Booking Cepat</h2>

                        @auth
                        <form id="booking-form" action="{{ route('user.bengkel.booking', ['id' => $tenant->getTenantKey()]) }}" method="POST" class="space-y-4 text-xs">
                            @csrf
                            @if ($vehicles->isNotEmpty())
                                <div>
                                    <label class="block text-slate-500 mb-1.5">Kendaraan tersimpan</label>
                                    <select name="vehicle_id" id="saved-vehicle" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-amber-500">
                                        <option value="">Isi kendaraan baru</option>
                                        @foreach ($vehicles as $vehicle)
                                            <option value="{{ $vehicle->id }}" data-plate="{{ $vehicle->license_plate }}" data-brand="{{ $vehicle->brand }}" data-model="{{ $vehicle->model }}" data-year="{{ $vehicle->year }}" data-odometer="{{ $vehicle->odometer }}">{{ $vehicle->license_plate }} — {{ $vehicle->brand }} {{ $vehicle->model }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div>
                                <label class="block text-slate-500 mb-1.5">Nomor Plat Kendaraan</label>
                                <input type="text" name="license_plate" id="booking-plate" value="{{ old('license_plate') }}" required maxlength="20" placeholder="Contoh: B 1234 XYZ"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-slate-500 mb-1.5">Merek Motor</label>
                                    <input type="text" name="brand" id="booking-brand" required maxlength="100" placeholder="Honda"
                                        class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500">
                                </div>
                                <div>
                                    <label class="block text-slate-500 mb-1.5">Model</label>
                                    <input type="text" name="model" id="booking-model" required maxlength="100" placeholder="BeAT"
                                        class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-slate-500 mb-1.5">Tahun</label>
                                    <input type="number" name="year" id="booking-year" min="1900" max="{{ now()->year + 1 }}"
                                        class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-amber-500">
                                </div>
                                <div>
                                    <label class="block text-slate-500 mb-1.5">Odometer (km)</label>
                                    <input type="number" name="odometer" id="booking-odometer" min="0" value="0"
                                        class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-amber-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-slate-500 mb-1.5">Tanggal Kedatangan</label>
                                <input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" value="{{ old('scheduled_date') }}" required
                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-amber-500">
                            </div>

                            <div>
                                <label class="block text-slate-500 mb-1.5">Pilih Jam Sesi Antrean</label>
                                <select name="scheduled_time" required
                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-amber-500">
                                    <option value="09:00">09:00</option>
                                    <option value="10:00">10:00</option>
                                    <option value="13:00">13:00</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-slate-500 mb-1.5">Keluhan / Catatan (Opsional)</label>
                                <textarea name="complaint" rows="2" maxlength="2000" placeholder="Contoh: Rem belakang agak bunyi..."
                                    class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500"></textarea>
                            </div>

                            <div class="pt-2 border-t border-slate-200">
                                <div class="flex justify-between text-slate-500 mb-3">
                                    <span>Estimasi Total</span>
                                    <span id="booking-estimate" class="text-sm font-bold text-amber-700">Rp 0</span>
                                </div>
                                <button type="submit"
                                    class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-3 rounded-xl text-xs transition shadow-sm shadow-blue-600/30">
                                    Konfirmasi & Ambil Antrean 🚀
                                </button>
                            </div>
                        </form>
                        @else
                            <p class="text-xs leading-relaxed text-slate-500">Masuk sebagai pelanggan untuk mengisi booking servis ke bengkel ini.</p>
                            <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-lg bg-amber-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-amber-700">Masuk untuk Booking Servis</a>
                        @endauth
                    </div>
                </div>

            </div>

        </main>
    </div>

    <!-- Footer -->
    <footer
        class="border-t border-slate-200 py-4 px-6 text-center text-[11px] text-slate-500 flex justify-between max-w-6xl mx-auto w-full mt-12">
        <span>© AMAHAY {{ now()->year }}</span>
        <span>SaaS Manajemen Bengkel & Konsumen Portal</span>
    </footer>
    <script>
        const formatRupiah = (amount) => `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`;
        const serviceOptions = document.querySelectorAll('.service-option');
        const updateEstimate = () => {
            const selectedService = document.querySelector('.service-option:checked');
            document.getElementById('booking-estimate').textContent = formatRupiah(selectedService ? Number(selectedService.dataset.price) : 0);
        };
        serviceOptions.forEach((option) => option.addEventListener('change', updateEstimate));
        updateEstimate();

        const savedVehicle = document.getElementById('saved-vehicle');
        if (savedVehicle) {
            savedVehicle.addEventListener('change', () => {
                const option = savedVehicle.selectedOptions[0];
                document.getElementById('booking-plate').value = option.dataset.plate || '';
                document.getElementById('booking-brand').value = option.dataset.brand || '';
                document.getElementById('booking-model').value = option.dataset.model || '';
                document.getElementById('booking-year').value = option.dataset.year || '';
                document.getElementById('booking-odometer').value = option.dataset.odometer || '0';
            });
        }

        function toggleDropdown() {
            const dropdown = document.getElementById('profile-dropdown');
            dropdown?.classList.toggle('hidden');
        }

        window.addEventListener('click', function (e) {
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