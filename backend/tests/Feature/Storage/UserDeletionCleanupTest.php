<?php

namespace Tests\Feature\Storage;

use App\Fakes\StorageFake;
use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserDeletionCleanupTest extends TestCase
{
    public function test_delete_account_rejected_with_wrong_password(): void
    {
        StorageFake::setUp();
        $this->actingAsUser();

        $response = $this->deleteJson('/api/v1/user', [
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }

    public function test_deleting_user_removes_all_files_from_storage(): void
    {
        $disk = StorageFake::setUp();
        $user = $this->actingAsUser();

        // Create 3 files for the user with testing disk and put them in the fake disk
        $diskName = config('storage.disk', 'testing');
        $files = File::factory()->count(3)->create(['user_id' => $user->id, 'disk' => $diskName]);
        foreach ($files as $file) {
            $disk->put($file->path, 'fake content');
        }

        // Verify files are in fake storage
        foreach ($files as $file) {
            $disk->assertExists($file->path);
        }

        // Delete the user account
        $response = $this->deleteJson('/api/v1/user', [
            'password' => 'password',
        ]);

        $response->assertSuccessful();

        // Verify files are removed from DB
        $this->assertDatabaseCount('files', 0);

        // Verify files are removed from fake storage
        foreach ($files as $file) {
            $disk->assertMissing($file->path);
        }
    }
}
