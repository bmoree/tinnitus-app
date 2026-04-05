<?php

namespace Tests\Feature\Device;

use App\Events\GenerationCompleted;
use App\Models\Generation;
use App\Models\User;
use App\Notifications\GenerationCompletedPush;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DeviceTokenTest extends TestCase
{
    public function test_register_token_stores_token_for_user(): void
    {
        $user = $this->actingAsUser();

        $response = $this->postJson('/api/v1/devices', [
            'token' => 'fcm-token-abc123',
            'platform' => 'ios',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-token-abc123',
            'platform' => 'ios',
        ]);
    }

    public function test_push_notification_dispatched_on_generation_completed(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $user->deviceTokens()->create([
            'token' => 'fcm-token-xyz789',
            'platform' => 'android',
        ]);

        $generation = Generation::factory()->completed()->create(['user_id' => $user->id]);

        // Trigger the listener that dispatches GenerationCompletedPush
        event(new GenerationCompleted($generation));

        Notification::assertSentTo($user, GenerationCompletedPush::class);
    }

    public function test_push_notification_payload_includes_deep_link(): void
    {
        $user = User::factory()->create();
        $generation = Generation::factory()->completed()->create(['user_id' => $user->id]);

        $notification = new GenerationCompletedPush($generation);
        $payload = $notification->toArray($user);

        $this->assertArrayHasKey('data', $payload);
        $this->assertArrayHasKey('deep_link', $payload['data']);
        $this->assertStringContainsString($generation->id, $payload['data']['deep_link']);
    }

    public function test_unregister_token_deletes_token(): void
    {
        $user = $this->actingAsUser();
        $user->deviceTokens()->create([
            'token' => 'fcm-token-to-delete',
            'platform' => 'ios',
        ]);

        $response = $this->deleteJson('/api/v1/devices', [
            'token' => 'fcm-token-to-delete',
        ]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-token-to-delete',
        ]);
    }

    public function test_register_token_requires_all_fields(): void
    {
        $this->actingAsUser();

        $response = $this->postJson('/api/v1/devices', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['token', 'platform']);
    }

    public function test_register_duplicate_token_is_handled(): void
    {
        $user = $this->actingAsUser();

        $this->postJson('/api/v1/devices', [
            'token' => 'fcm-duplicate-token',
            'platform' => 'ios',
        ]);

        $response = $this->postJson('/api/v1/devices', [
            'token' => 'fcm-duplicate-token',
            'platform' => 'ios',
        ]);

        // updateOrCreate means second registration is idempotent — no duplicates
        $response->assertStatus(201);
        $this->assertDatabaseCount('device_tokens', 1);
        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-duplicate-token',
        ]);
    }

    public function test_register_token_returns_401_unauthenticated(): void
    {
        $response = $this->postJson('/api/v1/devices', [
            'token' => 'fcm-token-unauth',
            'platform' => 'ios',
        ]);

        $response->assertStatus(401);
    }
}
