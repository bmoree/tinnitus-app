<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PendingEmailTest extends TestCase
{
    // ── ResendPendingEmailVerificationController ──────────────────────────────

    public function test_user_can_resend_pending_email_verification(): void
    {
        Notification::fake();

        $user = User::factory()->create(['pending_email' => 'pending@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/user/email/resend-verification');

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Verification email sent.']);
        Notification::assertSentOnDemand(VerifyPendingEmailNotification::class);
    }

    public function test_resend_fails_without_pending_email(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->postJson('/api/v1/user/email/resend-verification');

        $response->assertStatus(422);
        $response->assertJson(['message' => 'No pending email change found.']);
    }

    // ── CancelPendingEmailController ──────────────────────────────────────────

    public function test_user_can_cancel_pending_email(): void
    {
        $user = User::factory()->create(['pending_email' => 'cancel@example.com']);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->deleteJson('/api/v1/user/email/pending');

        $response->assertStatus(200);
        $this->assertNull($user->fresh()->pending_email);
    }

    public function test_cancel_works_even_without_pending_email(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->deleteJson('/api/v1/user/email/pending');

        $response->assertStatus(200);
        $this->assertNull($user->fresh()->pending_email);
    }

    // ── VerifyPendingEmailController ──────────────────────────────────────────

    public function test_pending_email_verified_via_signed_url(): void
    {
        $user = User::factory()->create(['pending_email' => 'verified@example.com']);

        $verifyUrl = URL::temporarySignedRoute(
            'pending-email.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->pending_email)],
        );

        $response = $this->get($verifyUrl);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'verified@example.com',
            'pending_email' => null,
        ]);
    }

    public function test_verify_pending_email_fails_with_invalid_hash(): void
    {
        $user = User::factory()->create(['pending_email' => 'pending@example.com']);

        $verifyUrl = URL::temporarySignedRoute(
            'pending-email.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => 'invalidhash'],
        );

        $response = $this->getJson($verifyUrl);

        $response->assertStatus(422);
    }

    public function test_verify_pending_email_fails_without_pending_email(): void
    {
        $user = User::factory()->create();

        $verifyUrl = URL::temporarySignedRoute(
            'pending-email.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('noemail@example.com')],
        );

        $response = $this->getJson($verifyUrl);

        $response->assertStatus(422);
    }
}
