<?php

namespace App\Observers;

use App\Models\User;
use App\Services\FileService;

class UserObserver
{
    public function __construct(private FileService $fileService) {}

    /**
     * Handle the User "deleting" event.
     * Removes all user files from S3 storage before the user record is deleted.
     */
    public function deleting(User $user): void
    {
        $this->fileService->deleteAllForUser($user);
    }
}
