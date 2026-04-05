<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ResendPendingEmailVerificationController extends Controller
{
    /**
     * Resend the verification email to the pending email address.
     */
    public function __invoke(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->pending_email) {
            return response()->json([
                'message' => 'No pending email change found.',
            ], 422);
        }

        Notification::route('mail', $user->pending_email)
            ->notify(new VerifyPendingEmailNotification($user));

        return response()->json(['message' => 'Verification email sent.']);
    }
}
