<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AMAHAY</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/bold-garage.css') }}">
</head>

<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center font-sans">

    <!-- Card Container Login -->
    <div class="bg-white border border-slate-200 p-10 rounded-3xl shadow-sm w-full max-w-md">
        <a href="{{ route('home') }}" class="mb-5 inline-flex text-xs text-slate-500 transition hover:text-amber-700">← Kembali ke Beranda</a>

        <!-- Logo & Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center space-x-2.5 mb-3">
                <div
                    class="w-10 h-10 bg-amber-600 rounded-xl flex items-center justify-center shadow-sm shadow-amber-900/30">
                    <!-- Icon Wrench / Kunci Pas Bengkel -->
                    <svg class="w-5 h-5 text-slate-900" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.9 6.9a2.12 2.12 0 1 1-3-3l6.9-6.9a6 6 0 0 1 7.94-7.94l-3.76 3.76z">
                        </path>
                    </svg>
                </div>
                <span class="text-2xl font-bold tracking-wider text-slate-900">AMAHAY</span>
            </div>
            <h2 id="login-title" class="text-lg font-semibold text-slate-900 mt-1">
                {{ $loginRole === 'tenant' ? 'Login Tenant' : ($loginRole === 'admin' ? 'Login Super Admin' : 'Login Konsumen') }}
            </h2>
            <p id="login-subtitle" class="text-xs text-slate-500 mt-1">
                @if ($loginRole === 'tenant')
                    Masuk untuk mengelola operasional bengkel Anda
                @elseif ($loginRole === 'admin')
                    Masuk untuk mengelola panel pusat SaaS AMAHAY
                @else
                    Masuk untuk cek riwayat dan booking servis motor Anda
                @endif
            </p>
        </div>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-700">
                {{ session('status') }}
            </p>
        @endif

        @if ($loginRole !== 'tenant')
            <div class="grid grid-cols-2 gap-2 bg-slate-50 p-1.5 rounded-xl mb-6 border border-slate-200">
                <button type="button" id="btn-user" onclick="switchRole('user')"
                    class="py-2.5 text-xs font-medium bg-amber-600 text-white rounded-lg shadow transition">Konsumen</button>
                <button type="button" id="btn-admin" onclick="switchRole('admin')"
                    class="py-2.5 text-xs font-medium text-slate-500 hover:text-slate-900 transition">Admin</button>
            </div>
        @endif

        <!-- Form Login -->
        <form action="{{ $loginRole === 'tenant' ? route('tenant.login.proses') : route('login.proses') }}" method="POST">
            @csrf
            @if ($loginRole !== 'tenant')
                <input type="hidden" name="role" id="login-role" value="{{ old('role', $loginRole) }}">
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif
            
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1.5">Username, Email atau No. WhatsApp</label>
                <input type="text" name="email" value="{{ old('email') }}" placeholder="username, nama@email.com, atau 08123456789" required
                    autocomplete="username"
                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition">
            </div>

            <div class="mt-4">
                <label class="block text-xs font-medium text-slate-600 mb-1.5">Password</label>
                <input type="password" name="password" placeholder="••••••••" required autocomplete="current-password"
                    class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:border-amber-400 transition">
            </div>

            <div class="flex items-center justify-between text-xs text-slate-500 py-4">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="remember" value="1"
                        class="rounded bg-white border-slate-200 text-amber-700 focus:ring-0 w-4 h-4">
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-amber-700 hover:underline">Lupa password?</a>
            </div>

            <button type="submit"
                class="w-full bg-amber-600 hover:bg-amber-700 text-white font-medium py-3 rounded-xl shadow-sm shadow-amber-900/30 transition duration-200 text-sm">
                Masuk ke Sistem
            </button>
        </form>

        <!-- Pembuatan tenant tersedia setelah pengguna membuat akun dan masuk -->
        <div class="text-center mt-6 text-xs text-slate-500">
            Belum punya akun utama? <a href="{{ route('register') }}" class="text-amber-700 hover:underline font-medium">Buat akun</a>
        </div>

    </div>

    @if ($loginRole !== 'tenant')
        <script>
            function switchRole(role) {
                const btnUser = document.getElementById('btn-user');
                const btnAdmin = document.getElementById('btn-admin');
                const title = document.getElementById('login-title');
                const subtitle = document.getElementById('login-subtitle');
                const selectedRole = document.getElementById('login-role');
                const inactiveClass = "py-2.5 text-xs font-medium text-slate-500 hover:text-slate-900 transition";
                const activeClass = "py-2.5 text-xs font-medium bg-amber-600 text-white rounded-lg shadow transition";

                btnUser.className = inactiveClass;
                btnAdmin.className = inactiveClass;

                if (role === 'user') {
                    selectedRole.value = 'user';
                    btnUser.className = activeClass;
                    title.innerText = "Login Konsumen";
                    subtitle.innerText = "Masuk untuk cek riwayat dan booking servis motor Anda";
                } else {
                    selectedRole.value = 'admin';
                    btnAdmin.className = activeClass;
                    title.innerText = "Login Super Admin";
                    subtitle.innerText = "Masuk untuk mengelola panel pusat SaaS AMAHAY";
                }
            }

            switchRole(document.getElementById('login-role').value);
        </script>
    @endif

</body>

</html>