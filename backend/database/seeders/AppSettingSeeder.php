<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    /**
     * Seed the app_settings table (idempotent — single-row pattern).
     */
    public function run(): void
    {
        AppSetting::firstOrCreate([], [
            'paid_mode' => false,
            'support_email' => 'support@example.com',
            'tos_url' => 'https://example.com/terms',
            'privacy_url' => 'https://example.com/privacy',
            'tos_version' => '1.0',
        ]);
    }
}
