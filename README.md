# AMAHAY — Sistem Manajemen Bengkel & Sparepart Multi-Tenant

AMAHAY adalah aplikasi web untuk mengelola operasional bengkel dan toko sparepart dalam arsitektur multi-tenant. Project ini menyiapkan satu platform pusat untuk pelanggan, owner bengkel, dan super admin dengan data operasional yang terpisah per tenant.

> README ini diperbarui sesuai dengan kondisi proyek saat ini.

## Ringkasan proyek

Aplikasi ini terdiri dari beberapa area utama:

- Area publik: landing page, login/register, katalog bengkel, promo, cek servis, dan profil pelanggan.
- Area konsumen: pencarian bengkel, detail bengkel, riwayat servis, serta registrasi kendaraan dan profil pengguna.
- Area owner/tenant: dashboard operasional, antrean kerja, kasir/POS, stok sparepart, mekanik, pelanggan, dan reminder servis.
- Area super admin: dashboard global, moderasi tenant, laporan, distribusi paket, dan pengaturan sistem.

## Fitur utama

### 1. Konsumen dan autentikasi

- Registrasi pengguna menggunakan username, nama, email atau nomor WhatsApp, password, dan konfirmasi password.
- Login berbasis username, email, atau nomor WhatsApp.
- Logout dan reset password berbasis token.
- Direktori bengkel yang bisa dicari berdasarkan nama atau domain.
- Halaman detail bengkel dan riwayat servis pelanggan.
- Akun utama dapat membuat tenant bengkel setelah login.

### 2. Operasional tenant bengkel

- Setiap tenant menggunakan database operasional yang terpisah.
- Dashboard ringkasan berdasarkan data tenant terkait.
- Antrean servis dan status pekerjaan.
- Kasir/POS untuk transaksi tunai dan pembayaran non-tunai.
- Manajemen stok sparepart dan level minimal stok.
- Unggah foto sparepart dan banner bengkel; katalog konsumen menampilkan gambar dengan ilustrasi fallback.
- Work Order selesai otomatis membuat invoice pending berisi jasa dan sparepart, lalu pembayaran tercatat pada POS.
- Data pelanggan dan mekanik.
- Pengingat servis otomatis setelah work order selesai atau transaksi kasir, dengan interval berdasarkan jenis servis/sparepart.
- Statistik pengingat terjadwal, jatuh tempo H-7, dan terlewat; owner dapat mengirim tautan WhatsApp atau membuat jadwal manual.
- Portal konsumen menampilkan pengingat dari bengkel terkait riwayat akun dan menyediakan booking dengan jenis servis terpilih.
- Navigasi operasional yang ramah untuk layar ponsel.

### 3. Pembayaran dan QRIS sandbox

- Kasir mendukung pembayaran tunai dan transfer bank manual (BCA, BNI, BRI, Mandiri, BSI).
- Integrasi QRIS sandbox untuk simulasi pembayaran dinamis dengan tagihan 15 menit.
- Status pembayaran dapat dimodelkan melalui simulator yang aman untuk pengujian.
- Fitur QRIS dirancang untuk lingkungan pengujian dan bukan untuk menerima uang sungguhan.
- Sandbox aktif secara default di lingkungan non-production, sedangkan production biasanya memerlukan konfigurasi eksplisit serta variabel seperti `QRIS_FAKE_ENABLED` sesuai kebutuhan.

### 4. Super Admin

- Dashboard global dan laporan data tenant.
- Manajemen tenant: aktif, non-aktif, diblokir, atau dihapus.
- Ringkasan keuangan dan aktivitas berdasarkan tenant yang tersedia.
- Distribusi paket dan pengaturan platform.
- Profil super admin dapat diperbarui.
- Estimasi paket bersifat metrik platform, bukan catatan pembayaran sebenarnya.

## Teknologi yang digunakan

- PHP `^8.3`
- Laravel `^13.17`
- `stancl/tenancy` `^3.10`
- MySQL/MariaDB atau SQLite sesuai konfigurasi local dan tenant
- Node.js + npm
- Vite `^8`
- Tailwind CSS `^4`
- PHPUnit `^12`
- `bacon/bacon-qr-code` untuk alur QRIS

## Persiapan local

Pastikan PHP, Composer, Node.js, npm, dan database yang akan dipakai sudah tersedia. Kemudian jalankan perintah berikut dari root proyek:

### Windows PowerShell

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

### Linux/macOS

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Setelah `php artisan serve` berjalan, buka URL yang ditampilkan, biasanya:

```text
http://127.0.0.1:8000
```

### Konfigurasi `.env`

Sebelum migrasi, sesuaikan nilai di `.env` sesuai lingkungan Anda. Minimal untuk database local, biasanya diperlukan:

```env
APP_NAME=AMAHAY
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE=/path/to/project/database/database.sqlite
```

Untuk setup MySQL, gunakan konfigurasi database seperti `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai server Anda.

> `.env` bersifat lokal dan jangan pernah di-commit ke repository.

## Multi-tenant dan domain

Project ini menggunakan struktur multi-tenant dengan database pusat dan database operasional per tenant. Saat tenant dibuat dari aplikasi, database tenant akan dipersiapkan otomatis berdasarkan konfigurasi tenancy. Setelah menerapkan versi yang menambah atau mengubah migrasi tenant pada instalasi yang sudah berjalan, jalankan `php artisan tenants:migrate --force` agar skema setiap database tenant diperbarui.

Domain utama aplikasi adalah `https://yumayume.id`. Domain tenant diatur melalui `TENANT_BASE_DOMAIN=yumayume.id`, sehingga tenant akan menggunakan alamat seperti `namabengkel.yumayume.id`. Jika variabel tersebut tidak diisi, aplikasi menggunakan host request saat ini. Untuk environment server, siapkan wildcard DNS dan konfigurasi reverse proxy/web server agar subdomain tenant bisa diakses.

## Struktur modular monolith

Aplikasi tetap satu Laravel app dan satu deployment. Kode fitur dikelompokkan berdasarkan domain di `app/Modules`; model bersama, middleware, provider, dan database tetap mengikuti struktur Laravel. Definisi route juga dipisahkan per modul, sedangkan file di `routes/` menjadi entry point.

```text
app/
├── Http/Controllers/Controller.php       # Base controller bersama
├── Models/                               # Entitas bersama antar modul
├── Http/Middleware/                      # Middleware lintas modul
├── Providers/                            # Wiring service dan tenancy
└── Modules/
    ├── Identity/
    │   ├── Http/Controllers/             # Login, registrasi, reset password
    │   └── Routes/web.php
    ├── Customer/
    │   ├── Http/Controllers/             # Direktori, booking, profil, servis
    │   └── Routes/web.php
    ├── Billing/
    │   └── Routes/web.php
    ├── Workshop/
    │   ├── Http/Controllers/             # Dashboard dan operasional bengkel
    │   ├── Routes/                       # Route web dan tenant
    │   └── Payments/                     # QRIS, gateway, data, dan exception
    └── Platform/
        ├── Http/Controllers/             # Registrasi/moderasi tenant dan admin
        ├── Routes/                       # Route publik, registrasi, dan admin
        └── Services/                     # Metrik platform
```

`routes/web.php` dan `routes/tenant.php` tetap menjadi entry point routing Laravel dan memuat route dari modul terkait. Pemisahan ini tidak mengubah URL, nama route, middleware, atau controller yang dipanggil. Migrasi pusat/tenant tetap berada di `database/migrations`; Blade tetap di `resources/views` dan dikelompokkan berdasarkan fitur (`auth`, `bengkel`, `tenant`, `superadmin`).

| Direktori | Keterangan |
| --- | --- |
| `app/Modules` | Controller dan layanan fitur yang dikelompokkan per domain |
| `app/Models` | Model bersama yang dipakai oleh beberapa modul |
| `app/Http/Middleware` | Middleware autentikasi dan validasi role/status tenant |
| `app/Providers` | Registrasi layanan dan integrasi tenancy |
| `database/migrations` | Skema database pusat |
| `database/migrations/tenant` | Skema database operasional per tenant |
| `resources/views` | Blade template yang dikelompokkan berdasarkan fitur |
| `routes` | Entry point rute web, tenant, dan console |
| `tests/Feature` | Test alur fungsional |

## Pengujian

Untuk menjalankan seluruh test yang tersedia:

```bash
php artisan test
```

Tes yang ada mencakup autentikasi, registrasi, isolasi data tenant, pengelolaan super admin, dan simulasi pembayaran QRIS sandbox.

## Catatan penting

- Jangan mengunggah `.env`, token, dump database, atau data pelanggan ke repository.
- Pastikan `git status` selalu dicek sebelum commit.
- Hindari menjalankan seeder pada database yang berisi data nyata tanpa mengecek dulu isi `database/seeders/DatabaseSeeder.php`.
- Sebelum menghapus tenant permanen, pastikan backup database tenant tersedia.
- QRIS sandbox cocok untuk testing, bukan untuk transaksi nyata.

## Status proyek

Proyek ini sudah mencakup fitur inti bisnis untuk platform bengkel dan sparepart berbasis tenant, termasuk operasional bengkel, customer portal, dan panel pengelola platform. Pengembangan selanjutnya dapat ditambah sesuai kebutuhan bisnis dan integrasi gateway pembayaran produksi.
