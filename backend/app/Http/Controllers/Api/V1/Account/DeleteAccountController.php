<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\DeleteAccountRequest;
use App\Models\User;

class DeleteAccountController extends Controller
{
    /**
     * Delete the authenticated user's account.
     */
    public function __invoke(DeleteAccountRequest $request)
    {
        /** @var User $user */
        $user = $request->user();

        $user->currentAccessToken()->delete();
        $user->delete();

        return response()->noContent();
    }
}
