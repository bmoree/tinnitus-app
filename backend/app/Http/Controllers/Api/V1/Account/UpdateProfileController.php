<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\UpdateProfileRequest;
use App\Models\User;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Support\Facades\Notification;

class UpdateProfileController extends Controller
{
    /**
     * Update the authenticated user's profile.
     */
    public function __invoke(UpdateProfileRequest $request)
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->email !== $user->email) {
            $emailTaken = User::where('id', '!=', $user->id)
                ->where(function ($query) use ($request) {
                    $query->where('email', $request->email)
                        ->orWhere('pending_email', $request->email);
                })
                ->exists();

            if ($emailTaken) {
                return response()->json([
                    'message' => 'The email has already been taken.',
                    'errors' => [
                        'email' => ['The email has already been taken.'],
                    ],
                ], 422);
            }

            $user->pending_email = $request->email;

            Notification::route('mail', $user->pending_email)
                ->notify(new VerifyPendingEmailNotification($user));
        }

        $user->name = $request->name;
        $user->save();

        return response()->json(['user' => $user->fresh()]);
    }
}
