<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminPassword = env('ADMIN_SEED_PASSWORD');
        if (app()->environment('production') && empty($adminPassword)) {
            throw new \RuntimeException('ADMIN_SEED_PASSWORD wajib diisi di environment production.');
        }

        $adminSeedPassword = $adminPassword ?: Str::random(24);
        $clientSeedPassword = env('CLIENT_SEED_PASSWORD') ?: Str::random(24);

        $users = [
            [
                'name' => 'Super Administrator',
                'email' => 'admin@nexabot.click',
                'password' => $adminSeedPassword,
                'role' => 'Super Admin',
                'phone' => '081234567890',
            ],
            [
                'name' => 'Admin Nexabot',
                'email' => 'admin@nexabot.com',
                'password' => $adminSeedPassword,
                'role' => 'Admin',
                'phone' => '081234567891',
            ],
            [
                'name' => 'Demo User',
                'email' => 'user@nexabot.com',
                'password' => $clientSeedPassword,
                'role' => 'Client',
                'phone' => '081234567892',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make($userData['password']),
                    'phone' => $userData['phone'],
                    'email_verified_at' => now(),
                    'status' => 'active',
                    'onboarding_completed' => true,
                    'onboarding_completed_at' => now(),
                    'dashboard_tour_completed' => true,
                    'dashboard_tour_completed_at' => now(),
                    'checklist_completed' => true,
                    'checklist_completed_at' => now(),
                ]
            );

            // Assign Spatie Role
            if (!empty($userData['role']) && Role::where('name', $userData['role'])->exists()) {
                $user->syncRoles([$userData['role']]);
            }

            // Provision starter subscription if client/user
            if ($userData['role'] === 'Client') {
                $user->provisionStarterSubscription();
            }

            // Create personal workspace if not exists
            if (!Workspace::where('owner_id', $user->id)->exists()) {
                $slug = Str::slug($user->name);
                if (empty($slug)) {
                    $slug = 'workspace-' . $user->id;
                }
                $baseSlug = $slug;
                $counter = 1;
                while (Workspace::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                Workspace::create([
                    'owner_id' => $user->id,
                    'name' => $user->name . "'s Workspace",
                    'slug' => $slug,
                ]);
            }
        }

        // Also assign Super Admin role to muhammadfasya578@gmail.com if present
        $owner = User::where('email', 'muhammadfasya578@gmail.com')->first();
        if ($owner) {
            $owner->syncRoles(['Super Admin']);
            $owner->update([
                'email_verified_at' => $owner->email_verified_at ?? now(),
                'status' => 'active',
                'onboarding_completed' => true,
                'onboarding_completed_at' => $owner->onboarding_completed_at ?? now(),
                'dashboard_tour_completed' => true,
                'checklist_completed' => true,
            ]);
        }
    }
}
