<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureUserIsEntitledPaidModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_entitled_route_passes_when_paid_mode_disabled(): void
    {
        config(['app.paid_mode' => false]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/premium/test');

        $response->assertOk();
    }

    public function test_entitled_route_blocks_unsubscribed_when_paid_mode_enabled(): void
    {
        config(['app.paid_mode' => true]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/premium/test');

        $response->assertForbidden()
            ->assertJson(['error' => 'subscription_required']);
    }

    public function test_entitled_route_passes_all_authenticated_users_when_paid_mode_disabled(): void
    {
        config(['app.paid_mode' => false]);

        // Multiple users without any subscription should all pass
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $this->actingAs($user1)->getJson('/api/v1/premium/test')->assertOk();
        $this->actingAs($user2)->getJson('/api/v1/premium/test')->assertOk();
    }
}
