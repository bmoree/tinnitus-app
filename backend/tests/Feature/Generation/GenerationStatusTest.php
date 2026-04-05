<?php

namespace Tests\Feature\Generation;

use App\Models\Generation;
use App\Models\User;
use Tests\TestCase;

class GenerationStatusTest extends TestCase
{
    public function test_user_can_view_own_generation_status(): void
    {
        $user = $this->actingAsUser();
        $generation = Generation::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/v1/generations/{$generation->id}");

        $response->assertStatus(200);
        $response->assertJsonFragment(['id' => $generation->id]);
    }

    public function test_user_cannot_view_another_users_generation(): void
    {
        $this->actingAsUser();

        $otherUser = User::factory()->create();
        $generation = Generation::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->getJson("/api/v1/generations/{$generation->id}");

        $response->assertStatus(403);
    }

    public function test_generation_status_endpoint_requires_auth(): void
    {
        $user = User::factory()->create();
        $generation = Generation::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/v1/generations/{$generation->id}");

        $response->assertStatus(401);
    }

    public function test_show_generation_returns_404_for_nonexistent_id(): void
    {
        $this->actingAsUser();

        $response = $this->getJson('/api/v1/generations/99999999');

        $response->assertStatus(404);
    }
}
