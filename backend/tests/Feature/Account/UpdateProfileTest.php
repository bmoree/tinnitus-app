<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    public function test_user_can_update_name(): void
    {
        [$user, $token] = $this->authenticatedUser();

        $response = $this->withToken($token)->patchJson('/api/v1/user/profile', [
            'name' => 'New Name',
            'email' => $user->email,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('user.name', 'New Name');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
    }

    public function test_user_can_initiate_email_change(): void
    {
        Notification::fake();

        [$user, $token] = $this->authenticatedUser();
        $newEmail = 'newemail@example.com';

        $response = $this->withToken($token)->patchJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $newEmail,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'pending_email' => $newEmail]);
        Notification::assertSentOnDemand(VerifyPendingEmailNotification::class);
    }

    public function test_email_change_rejected_if_already_taken(): void
    {
        [$user, $token] = $this->authenticatedUser();
        $otherUser = User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->withToken($token)->patchJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $otherUser->email,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_email_change_rejected_if_pending_by_another_user(): void
    {
        [$user, $token] = $this->authenticatedUser();
        User::factory()->create(['pending_email' => 'pending@example.com']);

        $response = $this->withToken($token)->patchJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => 'pending@example.com',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->patchJson('/api/v1/user/profile', [
            'name' => 'Name',
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(401);
    }
}
