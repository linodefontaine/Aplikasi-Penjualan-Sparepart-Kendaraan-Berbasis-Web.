<x-superadmin-layout
    title="Pengaturan Platform - AMAHAY Admin"
    headerTitle="Pengaturan Platform Global"
>
    <div>
        <h2 class="text-base font-bold text-slate-900">Konfigurasi Sistem Inti</h2>
        <p class="text-xs text-slate-500 mt-0.5">Ringkasan konfigurasi aplikasi dan gateway pembayaran yang aktif di lingkungan saat ini (read-only dari konfigurasi server).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3">Informasi Umum Platform</h3>
            <dl class="space-y-3 text-xs">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">Nama Aplikasi</dt>
                    <dd class="font-semibold text-slate-900">{{ config('app.name') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">URL Utama</dt>
                    <dd class="font-mono text-slate-900">{{ config('app.url') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">Lingkungan (Environment)</dt>
                    <dd class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] font-medium text-slate-700">{{ config('app.env') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Zona Waktu Server</dt>
                    <dd class="font-medium text-slate-900">{{ config('app.timezone') }}</dd>
                </div>
            </dl>
        </section>

        <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-sm font-semibold text-slate-900 border-b border-slate-200 pb-3">Status Gateway Pembayaran &amp; Layanan</h3>
            <dl class="space-y-3 text-xs">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">Mode QRIS Sandbox</dt>
                    <dd>
                        <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ config('services.qris.sandbox_enabled') ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                            {{ config('services.qris.sandbox_enabled') ? 'AKTIF (SANDBOX)' : 'NONAKTIF' }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">Merchant QRIS Demo</dt>
                    <dd class="font-medium text-slate-900">{{ config('services.qris.merchant_name') }} ({{ config('services.qris.merchant_city') }})</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-500">Bank Transfer Tersedia</dt>
                    <dd class="font-medium text-slate-900">{{ implode(', ', config('services.bank_transfer.banks', [])) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Pengaturan Dinamis Database</dt>
                    <dd class="text-amber-700 font-medium">Dikelola melalui file konfigurasi (.env)</dd>
                </div>
            </dl>
        </section>
    </div>
</x-superadmin-layout>
