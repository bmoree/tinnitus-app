<?php

namespace Tests\Feature\Config;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_endpoint_returns_paid_mode_false_by_default(): void
    {
        $response = $this->getJson('/api/v1/config');

        $response->assertOk()
            ->assertJson(['paid_mode' => false]);
    }

    public function test_config_endpoint_returns_paid_mode_true_when_enabled_in_db(): void
    {
        AppSetting::factory()->create(['paid_mode' => true]);

        $response = $this->getJson('/api/v1/config');

        $response->assertOk()
            ->assertJson(['paid_mode' => true]);
    }

    public function test_config_endpoint_falls_back_to_env_config_when_no_db_setting(): void
    {
        config(['app.paid_mode' => true]);

        $response = $this->getJson('/api/v1/config');

        $response->assertOk()
            ->assertJson(['paid_mode' => true]);
    }

    public function test_config_endpoint_accessible_without_authentication(): void
    {
        // No actingAs — unauthenticated request
        $response = $this->getJson('/api/v1/config');

        $response->assertOk();
    }
}
