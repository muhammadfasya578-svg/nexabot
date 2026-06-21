<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price' => 0,
                'description' => 'Pilihan gratis untuk mencoba fitur integrasi WhatsApp dasar dan AI Auto Reply.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 149000,
                'description' => 'Cocok untuk UMKM, personal brand, toko online, dan bisnis yang dikelola sendiri. Menggunakan API AI milik pelanggan sendiri.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Pro + AI',
                'slug' => 'pro-ai',
                'price' => 249000,
                'description' => 'Semua fitur Pro dengan AI Included (Kuota 10 Juta Token / Bulan). Tidak perlu menyiapkan API AI sendiri.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 349000,
                'description' => 'Cocok untuk bisnis dengan tim CS, admin, marketing, atau manager. Menggunakan API AI milik pelanggan sendiri.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Business + AI',
                'slug' => 'business-ai',
                'price' => 499000,
                'description' => 'Semua fitur Business dengan AI Included (Kuota 33,3 Juta Token / Bulan). Tidak perlu menyiapkan API AI sendiri.',
                'status' => 'active',
                'duration_days' => 30,
            ],
        ];

        $activeSlugs = array_column($packages, 'slug');
        Package::whereNotIn('slug', $activeSlugs)->update(['status' => 'inactive']);

        foreach ($packages as $pkg) {
            Package::updateOrCreate(
                ['slug' => $pkg['slug']],
                $pkg
            );
        }
    }
}
