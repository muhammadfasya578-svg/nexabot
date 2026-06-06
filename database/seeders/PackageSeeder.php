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
                'description' => '1 WhatsApp Device, AI Auto Reply, 100 Daily Replies, No Knowledge Base',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 49000,
                'description' => '3 WhatsApp Devices, Knowledge Base, Broadcast, 1000 Daily Replies',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'price' => 149000,
                'description' => '10 WhatsApp Devices, Unlimited Replies, Full Features, Automation, API Access',
                'status' => 'active',
                'duration_days' => 30,
            ],
            [
                'name' => 'Smart Admission',
                'slug' => 'smart-admission',
                'price' => 0,
                'description' => 'Sistem PMB/PPDB otomatis berbasis WhatsApp AI. Landing page pendaftaran, follow up calon siswa, broadcast informasi.',
                'status' => 'coming_soon',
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
