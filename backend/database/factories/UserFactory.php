<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * User with an active subscription (premium entitlement, 30 days remaining).
     */
    public function subscribed(): static
    {
        return $this->afterCreating(function ($user) {
            Subscription::factory()->active()->create(['user_id' => $user->id]);
        });
    }

    /**
     * User on a free trial (premium entitlement, 7 days remaining).
     */
    public function onTrial(): static
    {
        return $this->afterCreating(function ($user) {
            Subscription::factory()->trial()->create(['user_id' => $user->id]);
        });
    }

    /**
     * User whose subscription has expired.
     */
    public function expired(): static
    {
        return $this->afterCreating(function ($user) {
            Subscription::factory()->expired()->create(['user_id' => $user->id]);
        });
    }

    /**
     * Banned user — banned_at set to now(), ban_reason is 'Test ban'.
     */
    public function banned(): static
    {
        return $this->state(fn (array $attributes) => [
            'banned_at' => now(),
            'ban_reason' => 'Test ban',
        ]);
    }

    /**
     * Superadmin user with full /admin access.
     */
    public function superadmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_superadmin' => true,
        ]);
    }

    /**
     * User with subscription_override set to 'grant' — always subscribed regardless of DB state.
     */
    public function withOverrideGrant(): static
    {
        return $this->state(fn (array $attributes) => [
            'subscription_override' => 'grant',
        ]);
    }

    /**
     * User with subscription_override set to 'revoke' — never subscribed regardless of DB state.
     */
    public function withOverrideRevoke(): static
    {
        return $this->state(fn (array $attributes) => [
            'subscription_override' => 'revoke',
        ]);
    }
}
