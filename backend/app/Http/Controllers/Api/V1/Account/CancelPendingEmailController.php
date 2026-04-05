<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CancelPendingEmailController extends Controller
{
    /**
     * Cancel the pending email change for the authenticated user.
     */
    public function __invoke(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $user->pending_email = null;
        $user->save();

        return response()->json(['user' => $user->fresh()]);
    }
}
