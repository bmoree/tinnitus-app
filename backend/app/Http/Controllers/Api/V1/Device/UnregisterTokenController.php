<?php

namespace App\Http\Controllers\Api\V1\Device;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UnregisterTokenController extends Controller
{
    /**
     * Remove an FCM device token for the authenticated user.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $request->user()->deviceTokens()
            ->where('token', $validated['token'])
            ->delete();

        return response()->noContent();
    }
}
