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
                'description' => 'Paket pemula untuk automasi WhatsApp skala kecil.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 50000,
                'description' => 'Paket profesional untuk automasi bisnis menengah.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 100000,
                'description' => 'Paket lengkap untuk kebutuhan skala enterprise.',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Smart Admission',
                'slug' => 'smart-admission',
                'price' => 150000,
                'description' => 'Paket khusus automasi pendaftaran sekolah dan edukasi.',
                'status' => 'active',
                'duration_days' => 30,
            ],
        ];

        foreach ($packages as $pkg) {
            Package::updateOrCreate(
                ['slug' => $pkg['slug']],
                $pkg
            );
        }
    }
}
