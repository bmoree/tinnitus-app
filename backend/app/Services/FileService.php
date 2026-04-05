<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    /**
     * Upload a file to S3-compatible storage and create a File record.
     */
    public function upload(UploadedFile $uploadedFile, User $user, ?array $metadata = null): File
    {
        $disk = config('storage.disk');
        $extension = $uploadedFile->getClientOriginalExtension();
        $path = $user->id.'/'.(string) Str::uuid().'.'.$extension;

        Storage::disk($disk)->putFileAs(
            dirname($path),
            $uploadedFile,
            basename($path)
        );

        return File::create([
            'user_id' => $user->id,
            'disk' => $disk,
            'path' => $path,
            'filename' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $uploadedFile->getMimeType(),
            'size' => $uploadedFile->getSize(),
            'metadata' => $metadata,
        ]);
    }

    /**
     * Generate a temporary signed URL for a file.
     */
    public function signedUrl(File $file): string
    {
        $expiry = now()->addMinutes(config('storage.signed_url_expiry_minutes', 60));

        return Storage::disk($file->disk)->temporaryUrl($file->path, $expiry);
    }

    /**
     * Delete all files for a user from storage and database.
     */
    public function deleteAllForUser(User $user): void
    {
        $user->files()->chunkById(100, function ($files) {
            foreach ($files as $file) {
                Storage::disk($file->disk)->delete($file->path);
            }
        });

        $user->files()->delete();
    }
}
