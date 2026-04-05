<?php

namespace Tests\Unit\Middleware;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnsureUserIsEntitledTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Entitlement enforcement requires paid mode to be active
        config(['app.paid_mode' => true]);
    }

    /**
     * Creates a subscribed user whose entitlement_ids match the resolved entitlement ID
     * for 'premium' in the test environment (RC_ENTITLEMENT_PREMIUM env var).
     */
    private function subscribedUserWithPremiumEntitlement(): User
    {
        $user = User::factory()->create();
        $resolvedEntitlementId = config('revenuecat.entitlements.premium', 'pro');
        Subscription::factory()->create([
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active,
            'entitlement_ids' => [$resolvedEntitlementId],
        ]);

        return $user;
    }

    public function test_subscribed_user_passes_through(): void
    {
        $user = $this->subscribedUserWithPremiumEntitlement();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertOk();
    }

    public function test_unsubscribed_user_receives_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertForbidden();
        $response->assertJsonFragment(['redirect' => '/upgrade']);
    }

    public function test_user_with_grant_override_passes_through(): void
    {
        $user = User::factory()->withOverrideGrant()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertOk();
    }

    public function test_user_with_revoke_override_receives_403(): void
    {
        $resolvedEntitlementId = config('revenuecat.entitlements.premium', 'pro');
        $user = User::factory()->create();
        Subscription::factory()->create([
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active,
            'entitlement_ids' => [$resolvedEntitlementId],
        ]);
        $user->update(['subscription_override' => 'revoke']);
        $user->unsetRelation('subscription');
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertForbidden();
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/v1/premium/test');

        $response->assertUnauthorized();
    }

    public function test_user_on_grace_period_passes_through(): void
    {
        $resolvedEntitlementId = config('revenuecat.entitlements.premium', 'pro');
        $user = User::factory()->create();
        Subscription::factory()->create([
            'user_id' => $user->id,
            'status' => SubscriptionStatus::GracePeriod,
            'entitlement_ids' => [$resolvedEntitlementId],
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertOk();
    }

    public function test_user_on_trial_passes_through(): void
    {
        $resolvedEntitlementId = config('revenuecat.entitlements.premium', 'pro');
        $user = User::factory()->create();
        Subscription::factory()->trial()->create([
            'user_id' => $user->id,
            'entitlement_ids' => [$resolvedEntitlementId],
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertOk();
    }
}
