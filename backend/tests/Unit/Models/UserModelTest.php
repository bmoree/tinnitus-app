<?php

namespace Tests\Unit\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    public function test_password_is_hidden_from_serialization(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_remember_token_is_hidden_from_serialization(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_email_verified_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(Carbon::class, $user->email_verified_at);
    }

    public function test_is_superadmin_is_cast_to_boolean(): void
    {
        $user = User::factory()->superadmin()->create();

        $this->assertSame(true, $user->is_superadmin);
    }

    public function test_banned_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->banned()->create();

        $this->assertInstanceOf(Carbon::class, $user->banned_at);
    }

    public function test_fillable_contains_expected_fields(): void
    {
        $user = new User;
        $fillable = $user->getFillable();

        $expected = [
            'name',
            'email',
            'password',
            'pending_email',
            'revenuecat_id',
            'subscription_override',
            'banned_at',
            'ban_reason',
        ];

        foreach ($expected as $field) {
            $this->assertContains($field, $fillable, "Expected '{$field}' in fillable.");
        }
    }

    public function test_is_subscribed_returns_true_when_active_subscription_exists(): void
    {
        $user = User::factory()->subscribed()->create();

        $this->assertTrue($user->is_subscribed);
    }

    public function test_is_subscribed_returns_false_when_no_subscription(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->is_subscribed);
    }

    public function test_is_subscribed_returns_true_when_override_grant(): void
    {
        $user = User::factory()->withOverrideGrant()->create();

        $this->assertTrue($user->is_subscribed);
    }

    public function test_is_subscribed_returns_false_when_override_revoke(): void
    {
        $user = User::factory()->subscribed()->withOverrideRevoke()->create();

        $this->assertFalse($user->is_subscribed);
    }

    public function test_plan_returns_product_id_from_active_subscription(): void
    {
        $user = User::factory()->subscribed()->create();

        $this->assertNotNull($user->plan);
        $this->assertSame($user->subscription->revenuecat_product_id, $user->plan);
    }

    public function test_plan_returns_null_when_no_subscription(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->plan);
    }

    public function test_trial_ends_at_returns_date_when_on_trial(): void
    {
        $user = User::factory()->onTrial()->create();

        $this->assertNotNull($user->trial_ends_at);
        $this->assertInstanceOf(Carbon::class, $user->trial_ends_at);
    }

    public function test_trial_ends_at_returns_null_when_not_on_trial(): void
    {
        $user = User::factory()->subscribed()->create();

        $this->assertNull($user->trial_ends_at);
    }

    public function test_has_entitlement_returns_true_for_granted_entitlement(): void
    {
        // hasEntitlement('premium') resolves 'premium' via config(revenuecat.entitlements.premium)
        // and checks if the resolved ID is in the subscription's entitlement_ids.
        // We store the resolved ID directly to ensure the test is env-agnostic.
        $resolvedEntitlementId = config('revenuecat.entitlements.premium', 'pro');
        $user = User::factory()->create();
        Subscription::factory()->create([
            'user_id' => $user->id,
            'status' => SubscriptionStatus::Active,
            'entitlement_ids' => [$resolvedEntitlementId],
        ]);

        $this->assertTrue($user->hasEntitlement('premium'));
    }

    public function test_has_entitlement_returns_false_for_missing_entitlement(): void
    {
        $user = User::factory()->subscribed()->create();

        $this->assertFalse($user->hasEntitlement('nonexistent_entitlement_xyz'));
    }

    public function test_is_banned_returns_true_when_banned_at_set(): void
    {
        $user = User::factory()->banned()->create();

        $this->assertTrue($user->is_banned);
    }

    public function test_is_banned_returns_false_when_banned_at_null(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->is_banned);
    }

    public function test_has_pending_email_returns_true_when_pending_email_set(): void
    {
        $user = User::factory()->create(['pending_email' => 'new@test.com']);

        $this->assertTrue($user->has_pending_email);
    }

    public function test_has_pending_email_returns_false_when_null(): void
    {
        $user = User::factory()->create(['pending_email' => null]);

        $this->assertFalse($user->has_pending_email);
    }
}
