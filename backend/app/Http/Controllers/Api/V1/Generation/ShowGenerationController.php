<?php

namespace App\Http\Controllers\Api\V1\Generation;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\GenerationResource;
use App\Models\Generation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowGenerationController extends Controller
{
    public function __invoke(Request $request, Generation $generation): JsonResponse|GenerationResource
    {
        if ($generation->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return new GenerationResource($generation);
    }
}
