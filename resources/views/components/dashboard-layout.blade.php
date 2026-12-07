@props([
    'title',
    'brandName' => 'AMAHAY',
    'brandSubtitle' => null,
    'accent' => 'blue',
    'headerTitle',
    'headerSubtitle' => null,
    'navItems' => [],
    'mobileNavLabel' => 'Navigasi',
    'sidebarFooterNote' => null,
    'profileUrl' => null,
    'profileSubtitle' => null,
    'homeLink' => null,
    'showFlash' => true,
    'contentClass' => 'min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1',
])

@php
    $isSuperadminDashboard = request()->routeIs('superadmin.*');
    $isTenantDashboard = request()->routeIs('owner.*', 'tenant.*');
    $darkDashboard = $isSuperadminDashboard || $isTenantDashboard;
    $theme = $isSuperadminDashboard ? 'superadmin' : ($isTenantDashboard ? 'owner' : 'default');

    $palette = match ($accent) {
        'emerald' => [
            'brandBg' => 'bg-[#D97706]',
            'navActive' => 'bg-[#D97706]/15 text-[#D97706] font-medium shadow-sm border border-[#D97706]/30',
            'mobileActive' => 'bg-[#D97706]/15 text-[#D97706] font-medium border border-[#D97706]/30',
            'avatarBg' => 'bg-[#D97706]',
            'profileHover' => 'hover:border-[#D97706]',
            'homeHover' => 'hover:border-[#D97706] hover:text-[#FAFAFA]',
        ],
        'red' => [
            'brandBg' => 'bg-[#DC2626]',
            'navActive' => 'bg-red-50 text-[#DC2626] font-medium shadow-sm border border-red-200',
            'mobileActive' => 'bg-red-50 text-[#DC2626] font-medium border border-red-200',
            'avatarBg' => 'bg-[#DC2626]',
            'profileHover' => 'hover:border-[#DC2626]',
            'homeHover' => 'hover:border-[#DC2626] hover:text-[#18181B]',
        ],
        default => [
            'brandBg' => 'bg-[#DC2626]',
            'navActive' => 'bg-red-50 text-[#DC2626] font-medium shadow-sm border border-red-200',
            'mobileActive' => 'bg-red-50 text-[#DC2626] font-medium border border-red-200',
            'avatarBg' => 'bg-[#DC2626]',
            'profileHover' => 'hover:border-[#DC2626]',
            'homeHover' => 'hover:border-[#DC2626] hover:text-slate-900',
        ],
    };

    $user = auth()->user();
    $userInitial = strtoupper(substr((string) ($user?->name ?? 'A'), 0, 1));
    $visibleNavItems = collect($navItems)->filter(fn (array $item): bool => (bool) ($item['visible'] ?? true))->values();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
    {{ $extraHead ?? '' }}
</head>
<body data-theme="{{ $theme }}" {{ $attributes->merge(['class' => 'bg-slate-50 text-slate-900 min-h-screen font-sans flex']) }}>

    <!-- Sidebar Desktop -->
    <aside class="w-64 shrink-0 {{ $darkDashboard ? 'bg-[#18181B] text-[#FAFAFA] border-r border-[#3F3F46]' : 'bg-white border-r border-slate-200' }} shadow-sm flex-col justify-between hidden md:flex">
        <div>
            <!-- Brand / Logo -->
            <div class="h-16 flex items-center px-6 border-b border-slate-200 space-x-3">
                <div class="w-7 h-7 {{ $palette['brandBg'] }} rounded-lg flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-sm font-bold tracking-wider text-slate-900 block truncate">{{ $brandName }}</span>
                    @if ($brandSubtitle)
                        <span class="text-[10px] text-slate-500 block truncate">{{ $brandSubtitle }}</span>
                    @endif
                </div>
            </div>

            <!-- Menu Sidebar -->
            <nav aria-label="Menu utama" class="p-4 space-y-1.5 text-xs">
                @foreach ($visibleNavItems as $item)
                    <a href="{{ $item['url'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        class="flex items-center space-x-3 px-4 py-2.5 rounded-xl transition {{ $item['active'] ? $palette['navActive'] : ($darkDashboard ? 'text-zinc-300 hover:bg-[#27272A] hover:!text-white' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900') }} {{ $darkDashboard && $item['active'] ? '!text-[#DC2626] hover:!text-[#EF4444]' : '' }}">
                        <span aria-hidden="true">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <!-- Footer Sidebar: Info Akun & Tombol Logout -->
        <div class="p-4 border-t border-slate-200 space-y-3">
            @if ($user)
                @if ($profileUrl)
                    <a href="{{ $profileUrl }}" class="flex items-center space-x-3 p-2.5 rounded-xl border transition {{ $darkDashboard ? 'bg-[#27272A] border-[#3F3F46] hover:bg-[#3F3F46] hover:!text-white' : 'bg-slate-50 border-slate-200' }} {{ $palette['profileHover'] }}">
                        <div class="w-8 h-8 shrink-0 rounded-lg {{ $palette['avatarBg'] }} text-white font-bold flex items-center justify-center text-xs">{{ $userInitial }}</div>
                        <div class="min-w-0 text-xs">
                            <p class="font-bold {{ $darkDashboard ? '!text-white' : 'text-slate-900' }} truncate">{{ $user->name }}</p>
                            <p class="text-[10px] {{ $darkDashboard ? 'text-zinc-400' : 'text-slate-500' }} truncate">{{ $profileSubtitle ?: $user->role }}</p>
                        </div>
                    </a>
                @else
                    <div class="flex items-center space-x-3 bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                        <div class="w-8 h-8 shrink-0 rounded-lg {{ $palette['avatarBg'] }} text-white font-bold flex items-center justify-center text-xs">{{ $userInitial }}</div>
                        <div class="min-w-0 text-xs">
                            <p class="font-bold text-slate-900 truncate">{{ $user->name }}</p>
                            <p class="text-[10px] text-slate-500 truncate">{{ $profileSubtitle ?: $user->role }}</p>
                        </div>
                    </div>
                @endif
            @endif

            @if ($sidebarFooterNote)
                <p class="text-[10px] leading-relaxed text-slate-500">{{ $sidebarFooterNote }}</p>
            @endif

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-medium py-2 px-3 rounded-xl transition flex items-center justify-center space-x-2">
                    <span aria-hidden="true">🚪</span>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="flex-1 flex min-w-0 flex-col min-h-screen">

        <!-- Top Navbar -->
        <header class="min-h-16 h-auto {{ $darkDashboard ? 'bg-[#18181B] text-[#FAFAFA] border-b border-[#3F3F46]' : 'bg-white border-b border-slate-200' }} shadow-sm flex flex-col justify-between gap-3 px-4 py-3 lg:flex-row lg:items-center lg:px-8">
            <div class="min-w-0">
                <h1 class="text-xs font-bold text-slate-900 tracking-wide uppercase">{{ $headerTitle }}</h1>
                @if ($headerSubtitle)
                    <p class="mt-0.5 text-[10px] text-slate-500">{{ $headerSubtitle }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                {{ $headerActions ?? '' }}

                @if ($homeLink)
                    <a href="{{ $homeLink['url'] }}" class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-[10px] font-medium transition sm:text-xs {{ $darkDashboard ? 'border-[#3F3F46] bg-[#27272A] text-zinc-300 hover:bg-[#3F3F46] hover:!text-white' : 'border-slate-200 bg-white text-slate-600' }} {{ $darkDashboard ? '' : $palette['homeHover'] }}">
                        <span aria-hidden="true">←</span>
                        <span>{{ $homeLink['label'] }}</span>
                    </a>
                @endif

                <div class="text-right hidden sm:block">
                    <time id="dashboard-clock" class="block text-xs font-bold text-slate-900" datetime="{{ now('Asia/Jakarta')->toIso8601String() }}">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</time>
                    <time id="dashboard-date" class="block text-[10px] text-slate-500" datetime="{{ now('Asia/Jakarta')->toDateString() }}">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</time>
                </div>

                @if ($user)
                    @if ($profileUrl)
                        <a href="{{ $profileUrl }}" class="flex min-w-0 items-center gap-2 rounded-full border px-3 py-1.5 text-sm transition {{ $darkDashboard ? 'border-[#3F3F46] bg-[#27272A] !text-white hover:bg-[#3F3F46] hover:!text-white' : 'border-slate-200 bg-slate-50 text-slate-900' }} {{ $palette['profileHover'] }}">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#DC2626] font-bold text-white">{{ $userInitial }}</span>
                            <span class="min-w-0 text-left">
                                <span class="block truncate font-medium {{ $darkDashboard ? '!text-white' : 'text-slate-900' }}">{{ $user->name }}</span>
                                <span class="block text-xs {{ $darkDashboard ? 'text-[#A1A1AA]' : 'text-slate-500' }}">{{ $profileSubtitle ?: $user->role }}</span>
                            </span>
                            <span class="sr-only">Ubah profil</span>
                        </a>
                    @else
                        <div class="flex min-w-0 items-center gap-2 rounded-full border px-3 py-1.5 text-sm {{ $darkDashboard ? 'border-[#3F3F46] bg-[#27272A] text-[#FAFAFA]' : 'border-slate-200 bg-slate-50 text-slate-900' }}">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#DC2626] font-bold text-white">{{ $userInitial }}</span>
                            <span class="min-w-0 text-left">
                                <span class="block truncate font-medium {{ $darkDashboard ? 'text-[#FAFAFA]' : 'text-slate-900' }}">{{ $user->name }}</span>
                                <span class="block text-xs {{ $darkDashboard ? 'text-[#A1A1AA]' : 'text-slate-500' }}">{{ $profileSubtitle ?: $user->role }}</span>
                            </span>
                        </div>
                    @endif
                @endif
            </div>
        </header>

        <!-- Navigasi Mobile -->
        <nav aria-label="{{ $mobileNavLabel }}" class="md:hidden flex items-center gap-2 overflow-x-auto border-b {{ $darkDashboard ? 'border-[#3F3F46] bg-[#18181B] text-[#A1A1AA]' : 'border-slate-200 bg-white text-slate-500' }} px-4 py-3 text-xs">
            @foreach ($visibleNavItems as $item)
                <a href="{{ $item['url'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    class="shrink-0 rounded-lg px-3 py-2 transition {{ $item['active'] ? $palette['mobileActive'] : ($darkDashboard ? 'text-zinc-300 hover:bg-[#27272A] hover:!text-white' : 'hover:bg-slate-50 hover:text-slate-900') }} {{ $darkDashboard && $item['active'] ? '!text-[#DC2626] hover:!text-[#EF4444]' : '' }}">
                    {{ $item['mobileLabel'] ?? $item['label'] }}
                </a>
            @endforeach
            @if ($profileUrl)
                <a href="{{ $profileUrl }}" class="shrink-0 rounded-lg px-3 py-2 {{ $darkDashboard ? 'text-zinc-300 hover:bg-[#27272A] hover:!text-white' : 'hover:bg-slate-50 hover:text-slate-900' }}">Profil</a>
            @endif
            @if ($homeLink)
                <a href="{{ $homeLink['url'] }}" class="shrink-0 rounded-lg px-3 py-2 {{ $darkDashboard ? 'text-zinc-300 hover:bg-[#27272A] hover:!text-white' : 'hover:bg-slate-50 hover:text-slate-900' }}">Akun Utama</a>
            @endif
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 font-medium text-red-700 hover:bg-red-100">
                    Keluar
                </button>
            </form>
        </nav>

        <!-- Area Konten -->
        <div class="{{ $contentClass }}">
            @if ($showFlash)
                @if (session('success'))
                    <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700">
                        {{ session('success') }}
                    </p>
                @endif
                @if (session('error'))
                    <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                        {{ session('error') }}
                    </p>
                @endif
                @if ($errors->any())
                    <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                        {{ $errors->first() }}
                    </p>
                @endif
            @endif

            {{ $slot }}
        </div>
    </main>

    <script>
        (() => {
            const clockEl = document.getElementById('dashboard-clock');
            const dateEl = document.getElementById('dashboard-date');
            if (!clockEl || !dateEl) {
                return;
            }

            const jakartaTimeFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
            });
            const jakartaDateFormatter = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            });
            const isoDateFormatter = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            });

            const updateClock = () => {
                const now = new Date();
                clockEl.textContent = `${jakartaTimeFormatter.format(now)} WIB`;
                clockEl.dateTime = now.toISOString();
                dateEl.textContent = jakartaDateFormatter.format(now);
                dateEl.dateTime = isoDateFormatter.format(now);
            };

            updateClock();
            window.setInterval(updateClock, 1000);
        })();
    </script>
    {{ $scripts ?? '' }}
</body>
</html>
