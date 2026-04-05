<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DevSeeder extends Seeder
{
    /**
     * Seed development users: a regular user and a superadmin.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'user@saas.test',
            'email_verified_at' => now(),
        ]);

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@saas.test',
            'email_verified_at' => now(),
            'is_superadmin' => true,
        ]);
    }
}
