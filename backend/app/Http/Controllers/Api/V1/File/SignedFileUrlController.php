<?php

namespace App\Http\Controllers\Api\V1\File;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Services\FileService;
use Illuminate\Http\Request;

class SignedFileUrlController extends Controller
{
    public function __construct(private FileService $fileService) {}

    public function __invoke(Request $request, File $file)
    {
        if ($file->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'signed_url' => $this->fileService->signedUrl($file),
            'expires_in_minutes' => config('storage.signed_url_expiry_minutes', 60),
        ]);
    }
}
