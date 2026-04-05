<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // App settings — always seed (single-row, idempotent)
        $this->call([
            AppSettingSeeder::class,
        ]);

        if (app()->environment('local', 'testing')) {
            $this->call([
                DevSeeder::class,
            ]);
        }
    }
}
