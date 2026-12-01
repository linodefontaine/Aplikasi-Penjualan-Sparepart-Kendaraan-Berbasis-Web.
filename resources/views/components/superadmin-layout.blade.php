@props([
    'title',
    'headerTitle',
    'headerSubtitle' => null,
    'showFlash' => true,
    'contentClass' => 'min-w-0 p-4 sm:p-6 lg:p-8 space-y-6 flex-1',
])

@php
    $navItems = [
        [
            'label' => 'Dashboard Global',
            'mobileLabel' => 'Dashboard',
            'icon' => '📊',
            'url' => route('superadmin.home'),
            'active' => request()->routeIs('superadmin.home'),
        ],
        [
            'label' => 'Kelola Bengkel (Tenant)',
            'mobileLabel' => 'Tenant',
            'icon' => '🏢',
            'url' => route('superadmin.tenant'),
            'active' => request()->routeIs('superadmin.tenant*'),
        ],
        [
            'label' => 'Laporan Keuangan',
            'mobileLabel' => 'Laporan',
            'icon' => '💵',
            'url' => route('superadmin.laporan'),
            'active' => request()->routeIs('superadmin.laporan'),
        ],
        [
            'label' => 'Manajemen Paket',
            'mobileLabel' => 'Paket',
            'icon' => '📦',
            'url' => route('superadmin.paket'),
            'active' => request()->routeIs('superadmin.paket*'),
        ],
        [
            'label' => 'Pengaturan Platform',
            'mobileLabel' => 'Pengaturan',
            'icon' => '⚙️',
            'url' => route('superadmin.pengaturan'),
            'active' => request()->routeIs('superadmin.pengaturan'),
        ],
    ];
@endphp

<x-dashboard-layout
    :title="$title"
    brandName="AMAHAY Admin"
    brandSubtitle="Platform SaaS Pusat"
    accent="emerald"
    :headerTitle="$headerTitle"
    :headerSubtitle="$headerSubtitle"
    :navItems="$navItems"
    mobileNavLabel="Navigasi Super Admin"
    sidebarFooterNote="Sistem Multi-Tenant v1.0 · Super Admin Access"
    :profileUrl="route('superadmin.profile.edit')"
    profileSubtitle="Profil Super Admin"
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
