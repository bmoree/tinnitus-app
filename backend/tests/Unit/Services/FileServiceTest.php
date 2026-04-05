<?php

namespace Tests\Unit\Services;

use App\Fakes\StorageFake;
use App\Models\File;
use App\Models\User;
use App\Services\FileService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FileServiceTest extends TestCase
{
    private FileService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FileService::class);
    }

    public function test_upload_stores_file_and_creates_record(): void
    {
        $fakeDisk = StorageFake::setUp();
        $user = User::factory()->create();
        $uploadedFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $file = $this->service->upload($uploadedFile, $user);

        $this->assertInstanceOf(File::class, $file);
        $this->assertDatabaseHas('files', [
            'user_id' => $user->id,
            'filename' => 'document.pdf',
        ]);
        $fakeDisk->assertExists($file->path);
    }

    public function test_upload_stores_file_in_user_subdirectory(): void
    {
        StorageFake::setUp();
        $user = User::factory()->create();
        $uploadedFile = UploadedFile::fake()->create('image.jpg', 50, 'image/jpeg');

        $file = $this->service->upload($uploadedFile, $user);

        $this->assertStringStartsWith((string) $user->id.'/', $file->path);
    }

    public function test_signed_url_returns_temporary_url(): void
    {
        StorageFake::setUp();
        $user = User::factory()->create();
        $uploadedFile = UploadedFile::fake()->create('photo.png', 20, 'image/png');

        $file = $this->service->upload($uploadedFile, $user);
        $url = $this->service->signedUrl($file);

        $this->assertIsString($url);
        $this->assertNotEmpty($url);
    }

    public function test_delete_all_for_user_removes_files_from_storage_and_database(): void
    {
        $fakeDisk = StorageFake::setUp();
        $user = User::factory()->create();
        $disk = config('storage.disk', 'do-spaces');

        // Create 3 files for the user
        $files = [];
        for ($i = 0; $i < 3; $i++) {
            $uploadedFile = UploadedFile::fake()->create("file_{$i}.txt", 10, 'text/plain');
            $files[] = $this->service->upload($uploadedFile, $user);
        }

        $this->assertDatabaseCount('files', 3);

        $this->service->deleteAllForUser($user);

        $this->assertDatabaseCount('files', 0);
        foreach ($files as $file) {
            $fakeDisk->assertMissing($file->path);
        }
    }
}
