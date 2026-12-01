@props([
    'title',
    'headerTitle',
    'headerSubtitle' => null,
    'showFlash' => true,
    'contentClass' => 'min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1',
])

@php
    $isTenantDomain = request()->routeIs('tenant.*');
    $isOwner = auth()->user()?->role === 'Owner';
    $resolveUrl = static fn (string $ownerRoute, ?string $tenantRoute = null): string => ($tenantRoute && $isTenantDomain)
        ? route($tenantRoute)
        : route($ownerRoute);

    $navItems = [
        [
            'label' => 'Dashboard',
            'mobileLabel' => 'Dashboard',
            'icon' => '📊',
            'url' => $resolveUrl('owner.home', 'tenant.dashboard'),
            'active' => request()->routeIs('owner.home', 'tenant.dashboard'),
        ],
        [
            'label' => 'Antrean Service',
            'mobileLabel' => 'Antrean',
            'icon' => '🛠️',
            'url' => $resolveUrl('owner.antrean', 'tenant.antrean'),
            'active' => request()->routeIs('owner.antrean*', 'tenant.antrean'),
        ],
        [
            'label' => 'Kasir / POS',
            'mobileLabel' => 'Kasir',
            'icon' => '💰',
            'url' => $resolveUrl('owner.kasir', 'tenant.kasir'),
            'active' => request()->routeIs('owner.kasir*', 'tenant.kasir'),
        ],
        [
            'label' => 'Stok Sparepart',
            'mobileLabel' => 'Stok',
            'icon' => '📦',
            'url' => $resolveUrl('owner.stok', 'tenant.stok'),
            'active' => request()->routeIs('owner.stok*', 'tenant.stok'),
        ],
        [
            'label' => 'Pelanggan & Mekanik',
            'mobileLabel' => 'Pelanggan & Mekanik',
            'icon' => '👥',
            'url' => $resolveUrl('owner.mekanik', 'tenant.mekanik'),
            'active' => request()->routeIs('owner.mekanik*', 'tenant.mekanik'),
        ],
        [
            'label' => 'Pengingat Service',
            'mobileLabel' => 'Pengingat',
            'icon' => '🔔',
            'url' => $resolveUrl('owner.pengingat', 'tenant.pengingat'),
            'active' => request()->routeIs('owner.pengingat*', 'tenant.pengingat'),
        ],
        [
            'label' => 'Katalog & Pesanan',
            'mobileLabel' => 'Katalog & Pesanan',
            'icon' => '🛍️',
            'url' => route('owner.settings'),
            'active' => request()->routeIs('owner.settings*'),
            'visible' => $isOwner,
        ],
        [
            'label' => 'Langganan & Tagihan',
            'mobileLabel' => 'Langganan & Tagihan',
            'icon' => '🧾',
            'url' => route('owner.subscription'),
            'active' => request()->routeIs('owner.subscription*'),
            'visible' => $isOwner,
        ],
    ];
@endphp

<x-dashboard-layout
    :title="$title"
    brandName="AMAHAY"
    brandSubtitle="Bengkel & POS System"
    accent="blue"
    :headerTitle="$headerTitle"
    :headerSubtitle="$headerSubtitle"
    :navItems="$navItems"
    mobileNavLabel="Navigasi tenant"
    :homeLink="['label' => 'Kembali ke Akun Utama', 'url' => route('user.menu')]"
    :showFlash="$showFlash"
    :contentClass="$contentClass"
    {{ $attributes }}
>
    @isset($extraHead)
        <x-slot:extraHead>{{ $extraHead }}</x-slot:extraHead>
    @endisset

    @isset($headerActions)
        <x-slot:headerActions>{{ $headerActions }}</x-slot:headerActions>
    @endisset

    {{ $slot }}

    @isset($scripts)
        <x-slot:scripts>{{ $scripts }}</x-slot:scripts>
    @endisset
</x-dashboard-layout>
