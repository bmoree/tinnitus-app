<?php

namespace Tests\Feature\Storage;

use App\Fakes\StorageFake;
use App\Models\File;
use App\Models\User;
use Tests\TestCase;

class SignedUrlTest extends TestCase
{
    public function test_user_can_get_signed_url_for_own_file(): void
    {
        StorageFake::setUp();
        $user = $this->actingAsUser();

        // Create file record with the testing disk (matches StorageFake::setUp config)
        $file = File::factory()->create([
            'user_id' => $user->id,
            'disk' => config('storage.disk', 'testing'),
        ]);

        $response = $this->getJson("/api/v1/files/{$file->id}/url");

        $response->assertStatus(200);
        $response->assertJsonStructure(['signed_url', 'expires_in_minutes']);
    }

    public function test_user_cannot_get_signed_url_for_another_users_file(): void
    {
        StorageFake::setUp();
        $this->actingAsUser();

        $otherUser = User::factory()->create();
        $file = File::factory()->create([
            'user_id' => $otherUser->id,
            'disk' => config('storage.disk', 'testing'),
        ]);

        $response = $this->getJson("/api/v1/files/{$file->id}/url");

        $response->assertStatus(403);
    }

    public function test_signed_url_returns_401_for_unauthenticated_request(): void
    {
        StorageFake::setUp();
        $user = User::factory()->create();
        $file = File::factory()->create([
            'user_id' => $user->id,
            'disk' => config('storage.disk', 'testing'),
        ]);

        $response = $this->getJson("/api/v1/files/{$file->id}/url");

        $response->assertStatus(401);
    }

    public function test_signed_url_returns_404_for_nonexistent_file(): void
    {
        StorageFake::setUp();
        $this->actingAsUser();

        $response = $this->getJson('/api/v1/files/00000000-0000-0000-0000-000000000000/url');

        $response->assertStatus(404);
    }
}
