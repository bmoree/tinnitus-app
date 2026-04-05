<?php

namespace Tests\Feature\Webhook;

use App\Enums\SubscriptionStatus;
use App\Fakes\RevenueCatFake;
use App\Jobs\ProcessRevenueCatWebhook;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use Tests\TestCase;

/**
 * Integration tests for ProcessRevenueCatWebhook job event handlers.
 *
 * These tests call handle() directly — no Queue::fake() — so we verify
 * real DB state changes for all 14 event types.
 */
class ProcessRevenueCatWebhookIntegrationTest extends TestCase
{
    private string $appUserId = 'rc_integration_test_user';

    protected function setUp(): void
    {
        parent::setUp();
        config(['revenuecat.webhook_secret' => 'test-webhook-secret']);
        config(['revenuecat.api_key' => 'test-api-key']);
        config(['revenuecat.api_base_url' => 'https://api.revenuecat.com/v1']);
    }

    // -----------------------------------------------------------------------
    // Helper methods
    // -----------------------------------------------------------------------

    /**
     * Create a user with the shared RC app_user_id.
     */
    private function createRcUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge(
            ['revenuecat_id' => $this->appUserId],
            $attributes
        ));
    }

    /**
     * Build and persist a WebhookEvent from a RevenueCatFake payload.
     *
     * @param  array<string, mixed>  $payloadOverrides  Overrides for event fields inside the payload
     */
    private function createWebhookEvent(User $user, string $eventType, array $payloadOverrides = []): WebhookEvent
    {
        $payload = RevenueCatFake::webhookPayload($eventType, $user->revenuecat_id, $payloadOverrides);
        $eventData = $payload['event'] ?? $payload;

        return WebhookEvent::create([
            'event_id' => $eventData['id'] ?? fake()->uuid(),
            'event_type' => $eventType,
            'app_user_id' => $user->revenuecat_id,
            'payload' => $payload,
            'processed_at' => null,
        ]);
    }

    /**
     * Build a minimal active subscriber response for RC Fake.
     * Ensures verifyAndSyncSubscription does not overwrite our assertions.
     *
     * @return array<string, mixed>
     */
    private function activeSubscriberResponse(string $appUserId, string $productId = 'monthly_premium'): array
    {
        $expiresAt = now()->addDays(30)->toIso8601String();

        return [
            'entitlements' => [
                'premium' => [
                    'expires_date' => $expiresAt,
                    'product_identifier' => $productId,
                ],
            ],
            'subscriptions' => [
                $productId => [
                    'expires_date' => $expiresAt,
                    'purchase_date' => now()->subDay()->toIso8601String(),
                    'original_purchase_date' => 'original_tx_'.fake()->uuid(),
                    'store' => 'RC_BILLING',
                    'period_type' => 'NORMAL',
                    'billing_issues_detected_at' => null,
                    'grace_period_expires_date' => null,
                    'unsubscribe_detected_at' => null,
                ],
            ],
            'non_subscriptions' => [],
            'other_purchases' => [],
        ];
    }

    /**
     * Build an empty subscriber response for RC Fake (no active subscriptions).
     *
     * @return array<string, mixed>
     */
    private function emptySubscriberResponse(): array
    {
        return [
            'entitlements' => [],
            'subscriptions' => [],
            'non_subscriptions' => [],
            'other_purchases' => [],
        ];
    }

    /**
     * Invoke the job's handle() method via Laravel's DI container.
     */
    private function invokeJob(int $webhookEventId): void
    {
        $job = new ProcessRevenueCatWebhook($webhookEventId);
        app()->call([$job, 'handle']);
    }

    // -----------------------------------------------------------------------
    // Tests
    // -----------------------------------------------------------------------

    public function test_initial_purchase_creates_subscription(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_initial_'.fake()->uuid();

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'INITIAL_PURCHASE', [
            'original_transaction_id' => $transactionId,
            'product_id' => 'monthly_premium',
            'entitlement_ids' => ['premium'],
        ]);

        $this->invokeJob($webhookEvent->id);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'revenuecat_product_id' => 'monthly_premium',
            'status' => SubscriptionStatus::Active->value,
            'original_transaction_id' => $transactionId,
        ]);

        $subscription = $user->subscriptions()->where('original_transaction_id', $transactionId)->first();
        $this->assertNotNull($subscription);
        $this->assertContains('premium', $subscription->entitlement_ids);
        $this->assertNotNull($subscription->expires_at);

        $this->assertDatabaseHas('webhook_events', [
            'id' => $webhookEvent->id,
        ]);
        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_renewal_extends_expiry_and_clears_cancel_reason(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_renewal_'.fake()->uuid();
        $originalExpiry = now()->addDays(5);
        $newExpiryMs = now()->addDays(35)->timestamp * 1000;

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
            'status' => SubscriptionStatus::Active->value,
            'expires_at' => $originalExpiry,
            'cancel_reason' => 'user_cancelled',
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'RENEWAL', [
            'original_transaction_id' => $transactionId,
            'expiration_at_ms' => $newExpiryMs,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::Active, $subscription->status);
        $this->assertNull($subscription->cancel_reason);
        $this->assertGreaterThan($originalExpiry, $subscription->expires_at);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_cancellation_sets_cancel_reason(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_cancel_'.fake()->uuid();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
            'status' => SubscriptionStatus::Active->value,
            'cancel_reason' => null,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'CANCELLATION', [
            'original_transaction_id' => $transactionId,
            'cancel_reason' => 'user_cancelled',
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals('user_cancelled', $subscription->cancel_reason);
        // Status stays active — expires later
        $this->assertEquals(SubscriptionStatus::Active, $subscription->status);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_uncancellation_clears_cancel_reason(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_uncancel_'.fake()->uuid();

        $subscription = Subscription::factory()->cancelled()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'UNCANCELLATION', [
            'original_transaction_id' => $transactionId,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertNull($subscription->cancel_reason);
        $this->assertEquals(SubscriptionStatus::Active, $subscription->status);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_expiration_marks_subscription_expired(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_expire_'.fake()->uuid();

        $subscription = Subscription::factory()->active()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->emptySubscriberResponse()
        );

        $expiryMs = now()->subHour()->timestamp * 1000;

        $webhookEvent = $this->createWebhookEvent($user, 'EXPIRATION', [
            'original_transaction_id' => $transactionId,
            'expiration_at_ms' => $expiryMs,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::Expired, $subscription->status);
        $this->assertNotNull($subscription->expires_at);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_billing_issue_sets_billing_retry_status(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_billing_'.fake()->uuid();

        $subscription = Subscription::factory()->active()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'BILLING_ISSUE', [
            'original_transaction_id' => $transactionId,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::BillingRetry, $subscription->status);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_product_change_updates_product_id(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_product_change_'.fake()->uuid();

        $subscription = Subscription::factory()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
            'revenuecat_product_id' => 'monthly_premium',
            'status' => SubscriptionStatus::Active->value,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id, 'yearly_premium')
        );

        $webhookEvent = $this->createWebhookEvent($user, 'PRODUCT_CHANGE', [
            'original_transaction_id' => $transactionId,
            'product_id' => 'monthly_premium',
            'new_product_id' => 'yearly_premium',
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals('yearly_premium', $subscription->revenuecat_product_id);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_subscription_paused_sets_paused_status(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_paused_'.fake()->uuid();

        $subscription = Subscription::factory()->active()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->emptySubscriberResponse()
        );

        $webhookEvent = $this->createWebhookEvent($user, 'SUBSCRIPTION_PAUSED', [
            'original_transaction_id' => $transactionId,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::Paused, $subscription->status);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_subscription_extended_reactivates_and_extends_expiry(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_extended_'.fake()->uuid();
        $newExpiryMs = now()->addDays(60)->timestamp * 1000;

        $subscription = Subscription::factory()->expired()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'SUBSCRIPTION_EXTENDED', [
            'original_transaction_id' => $transactionId,
            'expiration_at_ms' => $newExpiryMs,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->expires_at->isFuture());

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_non_renewing_purchase_creates_subscription(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_non_renewing_'.fake()->uuid();

        $this->assertDatabaseCount('subscriptions', 0);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'NON_RENEWING_PURCHASE', [
            'original_transaction_id' => $transactionId,
            'product_id' => 'lifetime_premium',
            'entitlement_ids' => ['premium'],
        ]);

        $this->invokeJob($webhookEvent->id);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active->value,
            'original_transaction_id' => $transactionId,
        ]);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_temporary_entitlement_grant_creates_subscription(): void
    {
        $user = $this->createRcUser();

        $this->assertDatabaseCount('subscriptions', 0);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'TEMPORARY_ENTITLEMENT_GRANT', [
            'product_id' => 'monthly_premium',
            'entitlement_ids' => ['premium'],
        ]);

        $this->invokeJob($webhookEvent->id);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active->value,
            'original_transaction_id' => 'temp_grant_monthly_premium',
        ]);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_refund_reversed_reactivates_expired_subscription(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_refund_reversed_'.fake()->uuid();

        $subscription = Subscription::factory()->expired()->create([
            'user_id' => $user->id,
            'original_transaction_id' => $transactionId,
        ]);

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $webhookEvent = $this->createWebhookEvent($user, 'REFUND_REVERSED', [
            'original_transaction_id' => $transactionId,
        ]);

        $this->invokeJob($webhookEvent->id);

        $subscription->refresh();
        $this->assertEquals(SubscriptionStatus::Active, $subscription->status);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_transfer_logs_without_error(): void
    {
        $user = $this->createRcUser();

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->emptySubscriberResponse()
        );

        $webhookEvent = $this->createWebhookEvent($user, 'TRANSFER');

        $this->invokeJob($webhookEvent->id);

        // Transfer is log-only — no subscription changes
        $this->assertDatabaseCount('subscriptions', 0);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_invoice_issuance_logs_without_error(): void
    {
        $user = $this->createRcUser();

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->emptySubscriberResponse()
        );

        $webhookEvent = $this->createWebhookEvent($user, 'INVOICE_ISSUANCE');

        $this->invokeJob($webhookEvent->id);

        // Invoice issuance is informational only — no subscription changes
        $this->assertDatabaseCount('subscriptions', 0);

        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_unknown_user_marks_event_processed_without_crash(): void
    {
        // No user created — revenuecat_id will not match any user
        $unknownRcId = 'rc_unknown_user_'.fake()->uuid();

        RevenueCatFake::setUp();

        $webhookEvent = WebhookEvent::create([
            'event_id' => fake()->uuid(),
            'event_type' => 'INITIAL_PURCHASE',
            'app_user_id' => $unknownRcId,
            'payload' => RevenueCatFake::webhookPayload('INITIAL_PURCHASE', $unknownRcId),
            'processed_at' => null,
        ]);

        $this->invokeJob($webhookEvent->id);

        // No subscription created (user not found)
        $this->assertDatabaseCount('subscriptions', 0);

        // Event is marked as processed to prevent retries for unknown users
        $webhookEvent->refresh();
        $this->assertNotNull($webhookEvent->processed_at);
    }

    public function test_already_processed_event_is_skipped(): void
    {
        $user = $this->createRcUser();
        $transactionId = 'txn_already_processed_'.fake()->uuid();

        RevenueCatFake::setUp()->withSubscriber(
            $user->revenuecat_id,
            $this->activeSubscriberResponse($user->revenuecat_id)
        );

        $alreadyProcessedAt = now()->subMinutes(5);

        $webhookEvent = WebhookEvent::create([
            'event_id' => fake()->uuid(),
            'event_type' => 'INITIAL_PURCHASE',
            'app_user_id' => $user->revenuecat_id,
            'payload' => RevenueCatFake::webhookPayload('INITIAL_PURCHASE', $user->revenuecat_id, [
                'original_transaction_id' => $transactionId,
            ]),
            'processed_at' => $alreadyProcessedAt,
        ]);

        $this->invokeJob($webhookEvent->id);

        // Job returned early — no subscription created
        $this->assertDatabaseCount('subscriptions', 0);

        // processed_at must remain the original timestamp (not updated by a second run)
        $webhookEvent->refresh();
        $this->assertEquals(
            $alreadyProcessedAt->toDateTimeString(),
            $webhookEvent->processed_at->toDateTimeString()
        );
    }
}
