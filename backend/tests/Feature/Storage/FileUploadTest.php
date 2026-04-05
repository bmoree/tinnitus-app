<?php

namespace Tests\Feature\Storage;

use App\Fakes\StorageFake;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FileUploadTest extends TestCase
{
    public function test_authenticated_user_can_upload_file(): void
    {
        StorageFake::setUp();
        $user = $this->actingAsUser();

        $file = UploadedFile::fake()->image('test-photo.jpg');

        $response = $this->postJson('/api/v1/files', [
            'file' => $file,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data' => ['id', 'filename', 'mime_type', 'size']]);
        $this->assertDatabaseHas('files', [
            'user_id' => $user->id,
            'filename' => 'test-photo.jpg',
        ]);
    }

    public function test_upload_rejects_oversized_file(): void
    {
        StorageFake::setUp();
        $this->actingAsUser();

        // Create a file exceeding 50MB limit
        $file = UploadedFile::fake()->create('large-file.pdf', 60 * 1024, 'application/pdf');

        $response = $this->postJson('/api/v1/files', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['file']);
    }

    public function test_upload_rejects_disallowed_mime_type(): void
    {
        StorageFake::setUp();
        $this->actingAsUser();

        $file = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $response = $this->postJson('/api/v1/files', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['file']);
    }

    public function test_upload_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/files', [
            'file' => UploadedFile::fake()->image('test.jpg'),
        ]);

        $response->assertStatus(401);
    }

    public function test_upload_verifies_file_stored_on_correct_disk(): void
    {
        $disk = StorageFake::setUp();
        $user = $this->actingAsUser();

        $file = UploadedFile::fake()->image('disk-check.jpg');

        $response = $this->postJson('/api/v1/files', [
            'file' => $file,
        ]);

        $response->assertStatus(201);

        // Verify the DB record uses the correct disk name
        $fileRecord = \App\Models\File::where('user_id', $user->id)->first();
        $this->assertEquals(config('storage.disk', 'do-spaces'), $fileRecord->disk);

        // Verify the file actually exists on that disk
        $disk->assertExists($fileRecord->path);
    }
}
