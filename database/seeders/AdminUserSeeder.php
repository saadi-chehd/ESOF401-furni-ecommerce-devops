<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'Administrator']
        );

        $userRole = Role::firstOrCreate(
            ['name' => 'user'],
            ['description' => 'Customer']
        );

        $adminEmail = env('ADMIN_SEED_EMAIL', 'admin@furni.com');
        $adminPassword = env('ADMIN_SEED_PASSWORD', 'AdminPass123!');

        $adminUser = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Admin User',
                'password' => Hash::make($adminPassword),
                'email_verified_at' => now(),
            ]
        );

        $adminUser->roles()->syncWithoutDetaching([
            $adminRole->id,
            $userRole->id,
        ]);
    }
}
