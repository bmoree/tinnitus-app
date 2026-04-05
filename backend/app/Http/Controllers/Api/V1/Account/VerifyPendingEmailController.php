<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class VerifyPendingEmailController extends Controller
{
    /**
     * Verify the pending email address via signed URL.
     */
    public function __invoke(Request $request, string $id, string $hash)
    {
        $user = User::findOrFail($id);

        if (! $user->pending_email || ! hash_equals(sha1($user->pending_email), $hash)) {
            return response()->json([
                'message' => 'Invalid or expired verification link.',
            ], 422);
        }

        $user->email = $user->pending_email;
        $user->pending_email = null;
        $user->save();

        $frontendUrl = config('app.frontend_url', '/');

        return redirect($frontendUrl.'/settings?email_verified=true');
    }
}
