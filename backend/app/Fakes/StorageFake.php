<?php

namespace App\Fakes;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class StorageFake
{
    /**
     * Set up a fake disk matching the app's storage disk config.
     * Returns the fake disk instance for assertions.
     */
    public static function setUp(): FilesystemAdapter
    {
        $disk = config('storage.disk', 'do-spaces');
        Storage::fake($disk);

        return Storage::disk($disk);
    }
}
