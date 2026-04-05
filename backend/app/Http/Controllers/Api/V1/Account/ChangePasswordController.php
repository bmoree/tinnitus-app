<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\ChangePasswordRequest;
use App\Models\User;

class ChangePasswordController extends Controller
{
    /**
     * Update the authenticated user's password.
     */
    public function __invoke(ChangePasswordRequest $request)
    {
        /** @var User $user */
        $user = $request->user();

        $user->update(['password' => $request->password]);

        return response()->json(['message' => 'Password updated successfully.']);
    }
}
