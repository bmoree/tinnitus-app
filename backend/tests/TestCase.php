<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Create an authenticated user and return [User, token string].
     * Optionally apply factory states by method name.
     *
     * @param  list<string>  $states  Factory state method names to apply (e.g. ['subscribed', 'superadmin'])
     * @return array{0: User, 1: string}
     */
    protected function authenticatedUser(array $states = []): array
    {
        $factory = User::factory();

        foreach ($states as $state) {
            $factory = $factory->$state();
        }

        $user = $factory->create();
        $token = $user->createToken('test')->plainTextToken;

        return [$user, $token];
    }

    /**
     * Act as an authenticated user via Sanctum for API tests.
     * Creates a new user if none is provided.
     */
    protected function actingAsUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }
}
