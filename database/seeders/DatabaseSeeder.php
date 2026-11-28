<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\PostSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production') && empty(env('ADMIN_SEED_PASSWORD'))) {
            throw new \RuntimeException('ADMIN_SEED_PASSWORD wajib diisi di environment production.');
        }

        if (!app()->environment('production') && !User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            PackageSeeder::class,
            AITemplateSeeder::class,
            PostSeeder::class,
            FollowUpTemplateSeeder::class,
        ]);
    }
}
