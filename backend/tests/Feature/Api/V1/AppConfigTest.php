<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use Tests\TestCase;

class AppConfigTest extends TestCase
{
    public function test_config_endpoint_returns_200_with_expected_keys(): void
    {
        $response = $this->getJson('/api/v1/config');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'paid_mode',
            'support_email',
            'tos_url',
            'privacy_url',
            'tos_version',
        ]);
    }

    public function test_config_endpoint_works_without_authentication(): void
    {
        // No auth header — should still work
        $response = $this->getJson('/api/v1/config');

        $response->assertStatus(200);
    }

    public function test_config_endpoint_returns_defaults_when_no_settings_exist(): void
    {
        // Ensure no settings row exists
        AppSetting::query()->delete();

        $response = $this->getJson('/api/v1/config');

        $response->assertStatus(200);
        $response->assertJson([
            'paid_mode' => false,
            'support_email' => 'support@example.com',
            'tos_url' => 'https://example.com/terms',
            'privacy_url' => 'https://example.com/privacy',
            'tos_version' => '1.0',
        ]);
    }

    public function test_config_endpoint_returns_seeded_values(): void
    {
        AppSetting::factory()->create([
            'paid_mode' => true,
            'support_email' => 'help@myapp.com',
            'tos_url' => 'https://myapp.com/terms',
            'privacy_url' => 'https://myapp.com/privacy',
            'tos_version' => '2.0',
        ]);

        $response = $this->getJson('/api/v1/config');

        $response->assertStatus(200);
        $response->assertJson([
            'paid_mode' => true,
            'support_email' => 'help@myapp.com',
            'tos_url' => 'https://myapp.com/terms',
            'privacy_url' => 'https://myapp.com/privacy',
            'tos_version' => '2.0',
        ]);
    }
}
