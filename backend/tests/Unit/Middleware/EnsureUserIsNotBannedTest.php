<?php

namespace Tests\Unit\Middleware;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnsureUserIsNotBannedTest extends TestCase
{
    public function test_active_user_passes_through(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/user');

        $response->assertOk();
    }

    public function test_banned_user_receives_403(): void
    {
        $user = User::factory()->banned()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/user');

        $response->assertForbidden();
        $response->assertJsonFragment(['error' => 'account_banned']);
    }

    public function test_banned_user_token_is_revoked(): void
    {
        /** @var User $user */
        $user = User::factory()->banned()->create();
        $token = $user->createToken('test-token');
        $plainTextToken = $token->plainTextToken;

        $this->withToken($plainTextToken)->getJson('/api/v1/user');

        // Token should be deleted after ban check
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }

    public function test_unauthenticated_request_passes_through(): void
    {
        // No auth — ban middleware should pass through (can't ban unauthenticated requests)
        $response = $this->getJson('/api/v1/user');

        // Without auth, the auth:sanctum middleware returns 401, not 403
        // The ban middleware passes through and auth:sanctum handles it
        $response->assertUnauthorized();
    }
}
