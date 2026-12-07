<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            [
                'name' => 'Starter Tenant',
                'slug' => 'starter',
                'monthly_price' => 149000,
                'cashier_limit' => 2,
                'mechanic_limit' => 2,
                'benefits' => [
                    'Maksimal 2 karyawan/mekanik aktif.',
                    'Modul POS & stok terbatas.',
                    'Laporan bulanan sederhana.',
                ],
                'is_active' => true,
                'is_recommended' => false,
            ],
            [
                'name' => 'Pro Tenant',
                'slug' => 'pro',
                'monthly_price' => 249000,
                'cashier_limit' => 10,
                'mechanic_limit' => 10,
                'benefits' => [
                    'Maksimal 10 karyawan/mekanik aktif.',
                    'Manajemen antrean dan POS.',
                    'Laporan keuangan lengkap.',
                    'Backup otomatis mingguan.',
                ],
                'is_active' => true,
                'is_recommended' => true,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'monthly_price' => 499000,
                'cashier_limit' => null,
                'mechanic_limit' => null,
                'benefits' => [
                    'Karyawan/mekanik aktif tanpa batas.',
                    'Akses API dan integrasi.',
                    'Dukungan prioritas 24/7.',
                    'Domain dan identitas bengkel khusus.',
                ],
                'is_active' => true,
                'is_recommended' => false,
            ],
        ] as $plan) {
            DB::table('subscription_plans')->insertOrIgnore([
                ...$plan,
                'benefits' => json_encode($plan['benefits'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
