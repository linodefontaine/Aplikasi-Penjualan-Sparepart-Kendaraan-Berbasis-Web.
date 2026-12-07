<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Baru - AMAHAY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center font-sans px-4 py-10">
    <main class="bg-white border border-slate-200 p-8 md:p-10 rounded-3xl shadow-sm w-full max-w-md">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center gap-2.5 mb-3">
                <div class="w-10 h-10 bg-amber-600 rounded-xl flex items-center justify-center shadow-sm shadow-blue-600/30">
                    <svg class="w-5 h-5 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                    </svg>
                </div>
                <span class="text-2xl font-bold tracking-wider text-slate-900">AMAHAY</span>
            </div>
            <h1 class="text-lg font-semibold text-slate-900 mt-1">Buat Password Baru</h1>
            <p class="text-xs text-slate-500 mt-1">Gunakan password minimal 8 karakter.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="block text-xs font-medium text-slate-600 mb-1.5">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 transition">
            </div>
            <div>
                <label for="password" class="block text-xs font-medium text-slate-600 mb-1.5">Password baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 transition">
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-slate-600 mb-1.5">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-500 transition">
            </div>
            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-3 rounded-xl shadow-sm shadow-blue-600/30 transition duration-200 text-sm">Simpan password baru</button>
        </form>

        <div class="text-center mt-6 text-xs text-slate-500">
            <a href="{{ route('login') }}" class="text-amber-700 hover:underline font-medium">Kembali ke login</a>
        </div>
    </main>
</body>
</html>
