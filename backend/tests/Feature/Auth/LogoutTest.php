<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    public function test_authenticated_user_can_logout(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->postJson('/api/v1/auth/logout');

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Logged out successfully.']);
    }

    public function test_token_is_revoked_after_logout(): void
    {
        $user = \App\Models\User::factory()->create();
        $token = $user->createToken('auth-token')->plainTextToken;

        // Logout first request
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertStatus(200);

        // Verify the token is no longer in the database
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'auth-token',
        ]);
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);
    }
}
