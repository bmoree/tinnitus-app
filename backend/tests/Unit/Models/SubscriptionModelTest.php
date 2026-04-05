<?php

namespace Tests\Unit\Models;

use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionModelTest extends TestCase
{
    public function test_is_active_returns_true_for_active_status(): void
    {
        $subscription = Subscription::factory()->active()->create();

        $this->assertTrue($subscription->isActive());
    }

    public function test_is_active_returns_true_for_billing_retry_status(): void
    {
        $subscription = Subscription::factory()->billingRetry()->create();

        $this->assertTrue($subscription->isActive());
    }

    public function test_is_active_returns_true_for_grace_period_status(): void
    {
        $subscription = Subscription::factory()->gracePeriod()->create();

        $this->assertTrue($subscription->isActive());
    }

    public function test_is_active_returns_false_for_expired_status(): void
    {
        $subscription = Subscription::factory()->expired()->create();

        $this->assertFalse($subscription->isActive());
    }

    public function test_is_trial_returns_true_for_trial_period(): void
    {
        $subscription = Subscription::factory()->trial()->create();

        $this->assertTrue($subscription->isTrial());
    }

    public function test_is_trial_returns_false_for_normal_period(): void
    {
        $subscription = Subscription::factory()->active()->create();

        $this->assertFalse($subscription->isTrial());
    }

    public function test_has_entitlement_returns_true_when_entitlement_in_array(): void
    {
        $subscription = Subscription::factory()->create([
            'entitlement_ids' => ['premium'],
        ]);

        $this->assertTrue($subscription->hasEntitlement('premium'));
    }

    public function test_has_entitlement_returns_false_when_entitlement_not_in_array(): void
    {
        $subscription = Subscription::factory()->create([
            'entitlement_ids' => ['premium'],
        ]);

        $this->assertFalse($subscription->hasEntitlement('gold'));
    }

    public function test_entitlement_ids_is_cast_to_array(): void
    {
        $subscription = Subscription::factory()->create([
            'entitlement_ids' => ['premium'],
        ]);

        $this->assertIsArray($subscription->entitlement_ids);
    }

    public function test_expires_at_is_cast_to_datetime(): void
    {
        $subscription = Subscription::factory()->active()->create();

        $this->assertInstanceOf(Carbon::class, $subscription->expires_at);
    }

    public function test_purchased_at_is_cast_to_datetime(): void
    {
        $subscription = Subscription::factory()->active()->create();

        $this->assertInstanceOf(Carbon::class, $subscription->purchased_at);
    }
}
