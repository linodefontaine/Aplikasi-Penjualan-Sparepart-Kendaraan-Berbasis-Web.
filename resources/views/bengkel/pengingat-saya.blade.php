<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Servis Saya - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('user.menu') }}" class="text-sm font-bold tracking-wide text-white hover:!text-white">AMAHAY</a>
            <nav class="flex flex-wrap items-center gap-4 text-xs">
                <a href="{{ route('user.menu') }}" class="text-zinc-300 hover:!text-white">Cari Bengkel</a>
                <a href="{{ route('user.riwayat') }}" class="text-zinc-300 hover:!text-white">Riwayat</a>
                <a href="{{ route('user.pengingat') }}" aria-current="page" class="font-semibold !text-[#DC2626] hover:!text-[#EF4444]">Pengingat Servis Saya</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-10">
        <div class="mb-6">
            <h1 class="text-2xl font-bold">Pengingat Servis Saya</h1>
            <p class="mt-2 text-sm text-slate-600">Pantau jadwal perawatan kendaraan dari bengkel yang terhubung dengan riwayat servis Anda.</p>
        </div>
        @include('bengkel.partials.service-reminders')
    </main>
</body>
</html>
