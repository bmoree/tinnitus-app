<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    /**
     * A unique, strong password not in HIBP breached databases.
     * Used in registration tests that go through uncompromised() validation.
     */
    private string $safePassword = 'X7k!mQz3#wP9rL2v';

    public function test_user_can_register_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $this->safePassword,
            'password_confirmation' => $this->safePassword,
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email'],
        ]);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);

        // SC-1: revenuecat_id must be set to user.id on registration
        // so ProcessRevenueCatWebhook can resolve users from RC webhooks
        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user->revenuecat_id);
        $this->assertSame((string) $user->id, $user->revenuecat_id);
    }

    public function test_registration_sends_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'verify@example.com',
            'password' => $this->safePassword,
            'password_confirmation' => $this->safePassword,
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        Notification::assertSentTo(
            User::where('email', 'verify@example.com')->first(),
            VerifyEmail::class,
        );
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_registration_fails_with_missing_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_registration_fails_with_invalid_email_format(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'notanemail',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_registration_fails_with_short_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'short@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_with_password_confirmation_mismatch(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'mismatch@example.com',
            'password' => 'password123',
            'password_confirmation' => 'differentpassword',
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }

    public function test_registration_fails_without_tos_accepted(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'notos@example.com',
            'password' => $this->safePassword,
            'password_confirmation' => $this->safePassword,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tos_accepted']);
    }

    public function test_registration_fails_with_tos_accepted_false(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'tosfalse@example.com',
            'password' => $this->safePassword,
            'password_confirmation' => $this->safePassword,
            'tos_accepted' => false,
            'tos_version' => '1.0',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['tos_accepted']);
    }

    public function test_successful_registration_stores_tos_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'ToS User',
            'email' => 'tosuser@example.com',
            'password' => $this->safePassword,
            'password_confirmation' => $this->safePassword,
            'tos_accepted' => true,
            'tos_version' => '1.0',
        ]);

        $user = User::where('email', 'tosuser@example.com')->first();
        $this->assertNotNull($user->accepted_tos_at);
        $this->assertSame('1.0', $user->accepted_tos_version);
    }
}
