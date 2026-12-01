<x-superadmin-layout
    title="Profil Super Admin - AMAHAY Admin"
    headerTitle="Profil Super Admin"
    headerSubtitle="Perbarui identitas akun atau ganti password."
>
    <div class="mx-auto w-full max-w-3xl space-y-5">
        <a href="{{ route('superadmin.home') }}" class="inline-flex w-fit items-center gap-2 text-xs font-medium text-emerald-700 transition hover:text-emerald-800">
            <span aria-hidden="true">←</span>
            Kembali ke Dashboard Global
        </a>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <div class="mb-7 flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-lg font-bold text-white">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Profil Super Admin</h2>
                    <p class="mt-1 text-xs text-slate-500">Perbarui identitas akun atau ganti password.</p>
                </div>
            </div>

            <form action="{{ route('superadmin.profile.update') }}" method="POST" class="space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="username" class="block text-xs font-medium text-slate-600">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="30" autocomplete="username" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label for="name" class="block text-xs font-medium text-slate-600">Nama</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-medium text-slate-600">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label for="phone" class="block text-xs font-medium text-slate-600">Nomor WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="20" autocomplete="tel" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-5">
                    <h3 class="text-sm font-semibold text-slate-900">Ganti Password</h3>
                    <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti password.</p>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label for="current_password" class="block text-xs font-medium text-slate-600">Password saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label for="password" class="block text-xs font-medium text-slate-600">Password baru</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block text-xs font-medium text-slate-600">Konfirmasi password baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-emerald-600 py-3 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 sm:w-auto sm:px-8">
                    Simpan Profil
                </button>
            </form>
        </section>
    </div>
</x-superadmin-layout>
