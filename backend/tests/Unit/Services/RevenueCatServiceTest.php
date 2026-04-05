<?php

namespace Tests\Unit\Services;

use App\Enums\SubscriptionStatus;
use App\Fakes\RevenueCatFake;
use App\Models\User;
use App\Services\RevenueCatService;
use Tests\TestCase;

class RevenueCatServiceTest extends TestCase
{
    private RevenueCatService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RevenueCatService::class);
    }

    public function test_get_subscriber_returns_subscriber_data_on_success(): void
    {
        RevenueCatFake::setUp()->withSubscriber('user_123', [
            'entitlements' => [
                'premium' => [
                    'expires_date' => now()->addDays(30)->toIso8601String(),
                    'product_identifier' => 'monthly_premium',
                ],
            ],
            'subscriptions' => [],
        ]);

        $result = $this->service->getSubscriber('user_123');

        $this->assertNotNull($result);
        $this->assertArrayHasKey('entitlements', $result);
    }

    public function test_get_subscriber_returns_null_on_api_failure(): void
    {
        RevenueCatFake::setUp()->shouldFail();

        $result = $this->service->getSubscriber('user_123');

        $this->assertNull($result);
    }

    public function test_verify_and_sync_creates_subscription_from_rc_data(): void
    {
        $user = User::factory()->create([
            'revenuecat_id' => 'rc_user_123',
        ]);

        RevenueCatFake::setUp()->withSubscriber('rc_user_123', [
            'entitlements' => [
                'premium' => [
                    'expires_date' => now()->addDays(30)->toIso8601String(),
                ],
            ],
            'subscriptions' => [
                'monthly_premium' => [
                    'original_purchase_date' => now()->subDay()->toIso8601String(),
                    'purchase_date' => now()->subDay()->toIso8601String(),
                    'expires_date' => now()->addDays(30)->toIso8601String(),
                    'store' => 'RC_BILLING',
                    'period_type' => 'NORMAL',
                    'billing_issues_detected_at' => null,
                    'grace_period_expires_date' => null,
                    'unsubscribe_detected_at' => null,
                ],
            ],
        ]);

        $this->service->verifyAndSyncSubscription($user);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'revenuecat_product_id' => 'monthly_premium',
            'status' => SubscriptionStatus::Active->value,
        ]);
    }

    public function test_verify_and_sync_marks_all_expired_when_rc_has_no_subscriptions(): void
    {
        $user = User::factory()->subscribed()->create([
            'revenuecat_id' => 'rc_user_456',
        ]);

        RevenueCatFake::setUp()->withSubscriber('rc_user_456', [
            'entitlements' => [],
            'subscriptions' => [],
        ]);

        $this->service->verifyAndSyncSubscription($user);

        $this->assertDatabaseMissing('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active->value,
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Expired->value,
        ]);
    }

    public function test_verify_and_sync_does_nothing_when_user_has_no_revenuecat_id(): void
    {
        $user = User::factory()->create(['revenuecat_id' => null]);

        // No fake registered — real HTTP would fail, but we should never reach it
        $this->service->verifyAndSyncSubscription($user);

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_verify_and_sync_handles_billing_retry_status(): void
    {
        $user = User::factory()->create([
            'revenuecat_id' => 'rc_billing_retry',
        ]);

        RevenueCatFake::setUp()->withSubscriber('rc_billing_retry', [
            'entitlements' => [],
            'subscriptions' => [
                'monthly_premium' => [
                    'original_purchase_date' => now()->subDay()->toIso8601String(),
                    'purchase_date' => now()->subDay()->toIso8601String(),
                    'expires_date' => now()->addDays(3)->toIso8601String(),
                    'store' => 'RC_BILLING',
                    'period_type' => 'NORMAL',
                    'billing_issues_detected_at' => now()->toIso8601String(),
                    'grace_period_expires_date' => null,
                    'unsubscribe_detected_at' => null,
                ],
            ],
        ]);

        $this->service->verifyAndSyncSubscription($user);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::BillingRetry->value,
        ]);
    }

    public function test_verify_and_sync_handles_grace_period_status(): void
    {
        $user = User::factory()->create([
            'revenuecat_id' => 'rc_grace_period',
        ]);

        RevenueCatFake::setUp()->withSubscriber('rc_grace_period', [
            'entitlements' => [],
            'subscriptions' => [
                'monthly_premium' => [
                    'original_purchase_date' => now()->subDay()->toIso8601String(),
                    'purchase_date' => now()->subDay()->toIso8601String(),
                    'expires_date' => now()->subDay()->toIso8601String(),
                    'store' => 'RC_BILLING',
                    'period_type' => 'NORMAL',
                    'billing_issues_detected_at' => null,
                    'grace_period_expires_date' => now()->addDays(3)->toIso8601String(),
                    'unsubscribe_detected_at' => null,
                ],
            ],
        ]);

        $this->service->verifyAndSyncSubscription($user);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'status' => SubscriptionStatus::GracePeriod->value,
        ]);
    }
}
