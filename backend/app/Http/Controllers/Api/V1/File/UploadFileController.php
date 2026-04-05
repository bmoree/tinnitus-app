<?php

namespace App\Http\Controllers\Api\V1\File;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\File\UploadFileRequest;
use App\Http\Resources\Api\V1\FileResource;
use App\Services\FileService;

class UploadFileController extends Controller
{
    public function __construct(private FileService $fileService) {}

    public function __invoke(UploadFileRequest $request)
    {
        $metadata = $request->input('metadata')
            ? json_decode($request->input('metadata'), true)
            : null;

        $file = $this->fileService->upload(
            $request->file('file'),
            $request->user(),
            $metadata,
        );

        $signedUrl = $this->fileService->signedUrl($file);

        return (new FileResource($file))
            ->withSignedUrl($signedUrl)
            ->response()
            ->setStatusCode(201);
    }
}
