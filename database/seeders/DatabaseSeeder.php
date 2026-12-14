<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CatalogSeeder::class,
        ]);

        $userRole = Role::firstOrCreate(
            ['name' => 'user'],
            ['description' => 'Customer']
        );

        $customer = User::firstOrCreate(
            ['email' => env('DEMO_USER_EMAIL', 'customer@furni.com')],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make(env('DEMO_USER_PASSWORD', 'CustomerPass123!')),
                'email_verified_at' => now(),
            ]
        );

        $customer->roles()->syncWithoutDetaching([$userRole->id]);
    }
}
