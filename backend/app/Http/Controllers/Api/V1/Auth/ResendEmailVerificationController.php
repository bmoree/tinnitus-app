<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResendEmailVerificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        // Support both authenticated (existing session) and unauthenticated (lost session after register)
        $user = $request->user();

        if (! $user) {
            $request->validate(['email' => ['required', 'email']]);

            /** @var User|null $user */
            $user = User::where('email', $request->email)->first();

            // Always return 200 to prevent email enumeration
            if (! $user || $user->hasVerifiedEmail()) {
                return response()->json(['message' => 'If that email is registered and unverified, a new link has been sent.']);
            }
        } elseif ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification email sent.']);
    }
}
