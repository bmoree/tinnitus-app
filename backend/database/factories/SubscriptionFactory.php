<?php

namespace Database\Factories;

use App\Enums\SubscriptionPeriod;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionStore;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * Define the model's default state.
     * Defaults to an active subscription with the premium entitlement.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'revenuecat_product_id' => 'monthly_premium',
            'entitlement_ids' => ['premium'],
            'store' => SubscriptionStore::RcBilling,
            'status' => SubscriptionStatus::Active,
            'period_type' => SubscriptionPeriod::Normal,
            'purchased_at' => now()->subDays(1),
            'expires_at' => now()->addDays(30),
            'cancel_reason' => null,
            'original_transaction_id' => fake()->uuid(),
        ];
    }

    /**
     * Active subscription expiring in 30 days with premium entitlement.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Active,
            'period_type' => SubscriptionPeriod::Normal,
            'entitlement_ids' => ['premium'],
            'expires_at' => now()->addDays(30),
            'cancel_reason' => null,
        ]);
    }

    /**
     * Trial subscription expiring in 7 days.
     */
    public function trial(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Active,
            'period_type' => SubscriptionPeriod::Trial,
            'entitlement_ids' => ['premium'],
            'expires_at' => now()->addDays(7),
            'cancel_reason' => null,
        ]);
    }

    /**
     * Expired subscription (expires_at in the past).
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Expired,
            'expires_at' => now()->subDay(),
            'cancel_reason' => null,
        ]);
    }

    /**
     * Subscription in grace period (expired but still within grace window).
     */
    public function gracePeriod(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::GracePeriod,
            'expires_at' => now()->subDay(),
            'entitlement_ids' => ['premium'],
            'cancel_reason' => null,
        ]);
    }

    /**
     * Subscription in billing retry period (payment failed, retrying).
     */
    public function billingRetry(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::BillingRetry,
            'expires_at' => now()->addDays(3),
            'entitlement_ids' => ['premium'],
            'cancel_reason' => null,
        ]);
    }

    /**
     * Cancelled subscription (still active until expires_at but user has cancelled).
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SubscriptionStatus::Active,
            'period_type' => SubscriptionPeriod::Normal,
            'entitlement_ids' => ['premium'],
            'expires_at' => now()->addDays(10),
            'cancel_reason' => 'user_cancelled',
        ]);
    }
}
