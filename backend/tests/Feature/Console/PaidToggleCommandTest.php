<?php

namespace Tests\Feature\Console;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaidToggleCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_enable_command_succeeds(): void
    {
        $this->artisan('paid:enable')
            ->assertSuccessful();
    }

    public function test_paid_disable_command_succeeds(): void
    {
        $this->artisan('paid:disable')
            ->assertSuccessful();
    }

    public function test_paid_enable_sets_paid_mode_true_in_db(): void
    {
        $this->artisan('paid:enable')->assertSuccessful();

        $setting = AppSetting::current();
        $this->assertTrue($setting->paid_mode);
    }

    public function test_paid_disable_sets_paid_mode_false_in_db(): void
    {
        AppSetting::factory()->create(['paid_mode' => true]);

        $this->artisan('paid:disable')->assertSuccessful();

        $setting = AppSetting::first();
        $this->assertFalse($setting->paid_mode);
    }

    public function test_paid_enable_updates_env_file(): void
    {
        $envPath = app()->environmentFilePath();
        $original = file_get_contents($envPath);

        if (! str_contains($original, 'PAID_MODE_ENABLED')) {
            file_put_contents($envPath, $original . "\nPAID_MODE_ENABLED=false\n");
        }

        $this->artisan('paid:enable')->assertSuccessful();

        $this->assertStringContainsString(
            'PAID_MODE_ENABLED=true',
            file_get_contents($envPath)
        );

        // Restore original .env
        file_put_contents($envPath, $original);
    }

    public function test_paid_disable_updates_env_file(): void
    {
        $envPath = app()->environmentFilePath();
        $original = file_get_contents($envPath);

        $modified = $original;
        if (str_contains($modified, 'PAID_MODE_ENABLED=false')) {
            $modified = str_replace('PAID_MODE_ENABLED=false', 'PAID_MODE_ENABLED=true', $modified);
        } elseif (! str_contains($modified, 'PAID_MODE_ENABLED')) {
            $modified .= "\nPAID_MODE_ENABLED=true\n";
        }
        file_put_contents($envPath, $modified);

        $this->artisan('paid:disable')->assertSuccessful();

        $this->assertStringContainsString(
            'PAID_MODE_ENABLED=false',
            file_get_contents($envPath)
        );

        // Restore original .env
        file_put_contents($envPath, $original);
    }
}
