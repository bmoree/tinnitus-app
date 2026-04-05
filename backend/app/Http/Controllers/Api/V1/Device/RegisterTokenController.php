<?php

namespace App\Http\Controllers\Api\V1\Device;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegisterTokenController extends Controller
{
    /**
     * Register or update an FCM device token for the authenticated user.
     *
     * MOB-09: Stores the FCM registration token server-side against the user.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['required', 'string', 'in:ios,android'],
        ]);

        $deviceToken = $request->user()->deviceTokens()->updateOrCreate(
            ['token' => $validated['token']],
            ['platform' => $validated['platform']],
        );

        return response()->json($deviceToken, 201);
    }
}
