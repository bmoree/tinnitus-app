<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class ResendEmailVerificationTest extends TestCase
{
    public function test_unauthenticated_unverified_user_can_resend_verification(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'unverified@example.com']);

        $response = $this->postJson('/api/v1/auth/email/resend', [
            'email' => 'unverified@example.com',
        ]);

        $response->assertStatus(200);
    }

    public function test_unauthenticated_resend_always_returns_200_for_unknown_email(): void
    {
        $response = $this->postJson('/api/v1/auth/email/resend', [
            'email' => 'unknown@example.com',
        ]);

        $response->assertStatus(200);
    }

    public function test_unauthenticated_resend_returns_200_for_already_verified(): void
    {
        User::factory()->create(['email' => 'verified@example.com']);

        $response = $this->postJson('/api/v1/auth/email/resend', [
            'email' => 'verified@example.com',
        ]);

        $response->assertStatus(200);
    }

    public function test_authenticated_unverified_user_can_resend(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/auth/email/resend');

        $response->assertStatus(200);
    }

    public function test_authenticated_verified_user_gets_already_verified_message(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->postJson('/api/v1/auth/email/resend');

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Email already verified.']);
    }
}
