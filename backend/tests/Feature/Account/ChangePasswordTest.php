<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'currentpassword1']);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->patchJson('/api/v1/user/password', [
            'current_password' => 'currentpassword1',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Password updated successfully.']);
    }

    public function test_change_password_requires_current_password(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->patchJson('/api/v1/user/password', [
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['current_password']);
    }

    public function test_change_password_fails_with_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => 'correctpassword']);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->patchJson('/api/v1/user/password', [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['current_password']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->patchJson('/api/v1/user/password', [
            'current_password' => 'password',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        $response->assertStatus(401);
    }
}
