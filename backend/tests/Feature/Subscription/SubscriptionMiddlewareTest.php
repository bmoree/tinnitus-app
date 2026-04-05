<?php

namespace Tests\Feature\Subscription;

use App\Models\Subscription;
use App\Models\User;
use Tests\TestCase;

class SubscriptionMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Entitlement enforcement requires paid mode to be active
        config(['app.paid_mode' => true]);
    }

    public function test_subscribed_user_can_access_premium_route(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->active()->create(['user_id' => $user->id]);
        $this->actingAsUser($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertStatus(200);
        $response->assertJsonFragment(['message' => 'You have premium access!']);
    }

    public function test_unsubscribed_user_is_blocked_from_premium_route(): void
    {
        $this->actingAsUser();

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertStatus(403);
    }

    public function test_superadmin_override_grants_access(): void
    {
        $user = User::factory()->withOverrideGrant()->create();
        $this->actingAsUser($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertStatus(200);
    }

    public function test_cancelled_subscription_in_grace_period_still_has_access(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->gracePeriod()->create(['user_id' => $user->id]);
        $this->actingAsUser($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertStatus(200);
    }

    public function test_expired_subscription_blocked_from_premium_routes(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->expired()->create(['user_id' => $user->id]);
        $this->actingAsUser($user);

        $response = $this->getJson('/api/v1/premium/test');

        $response->assertStatus(403);
    }
}
