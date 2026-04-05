<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'accepted_tos_at' => now(),
            'accepted_tos_version' => $request->tos_version,
        ]);

        // Set revenuecat_id to the user's ID (SC-1).
        // RC SDK is configured with user.id as app_user_id — this enables
        // ProcessRevenueCatWebhook to look up users by revenuecat_id.
        $user->update(['revenuecat_id' => (string) $user->id]);

        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Registration successful. Please check your email to verify your account.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }
}
