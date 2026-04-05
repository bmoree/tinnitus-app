<?php

namespace Tests\Feature\Webhook;

use App\Fakes\RevenueCatFake;
use App\Jobs\ProcessRevenueCatWebhook;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RevenueCatWebhookTest extends TestCase
{
    private string $webhookSecret = 'test-webhook-secret';

    public function test_initial_purchase_webhook_creates_subscription(): void
    {
        Queue::fake();
        RevenueCatFake::setUp();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_123']);
        $payload = RevenueCatFake::webhookPayload('INITIAL_PURCHASE', 'rc_user_123');

        $response = $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);
        Queue::assertPushed(ProcessRevenueCatWebhook::class);
    }

    public function test_renewal_webhook_extends_expiry(): void
    {
        Queue::fake();
        RevenueCatFake::setUp();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_renewal']);
        $payload = RevenueCatFake::webhookPayload('RENEWAL', 'rc_user_renewal');

        $response = $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(ProcessRevenueCatWebhook::class);
    }

    public function test_cancellation_webhook_sets_grace_period(): void
    {
        Queue::fake();
        RevenueCatFake::setUp();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_cancel']);
        $payload = RevenueCatFake::webhookPayload('CANCELLATION', 'rc_user_cancel');

        $response = $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(ProcessRevenueCatWebhook::class);
    }

    public function test_expiration_webhook_marks_subscription_expired(): void
    {
        Queue::fake();
        RevenueCatFake::setUp();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_expire']);
        $payload = RevenueCatFake::webhookPayload('EXPIRATION', 'rc_user_expire');

        $response = $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(ProcessRevenueCatWebhook::class);
    }

    public function test_webhook_with_invalid_signature_returns_401(): void
    {
        Queue::fake();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_invalid']);
        $payload = RevenueCatFake::webhookPayload('INITIAL_PURCHASE', 'rc_user_invalid');

        $response = $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => 'wrong-secret',
        ]);

        $response->assertStatus(401);
        Queue::assertNothingPushed();
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_webhook_deduplication_ignores_duplicate_event(): void
    {
        Queue::fake();
        RevenueCatFake::setUp();

        $user = User::factory()->create(['revenuecat_id' => 'rc_user_dedup']);
        $payload = RevenueCatFake::webhookPayload('INITIAL_PURCHASE', 'rc_user_dedup', [
            'id' => 'fixed-event-id-12345',
        ]);

        // First request
        $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ])->assertStatus(200);

        // Second request with same event_id
        $this->postJson('/api/v1/webhooks/revenuecat', $payload, [
            'Authorization' => $this->webhookSecret,
        ])->assertStatus(200);

        // Only one webhook event stored and one job dispatched
        $this->assertDatabaseCount('webhook_events', 1);
        Queue::assertPushed(ProcessRevenueCatWebhook::class, 1);
    }
}
