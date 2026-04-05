<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    /**
     * Handle an incoming request.
     *
     * Blocks banned users from all API requests by revoking their current
     * token and returning a 403 response. Safe for unauthenticated requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_banned) {
            // Revoke current token to force re-authentication after un-ban
            $user->currentAccessToken()?->delete();

            return response()->json([
                'error' => 'account_banned',
                'message' => 'Your account has been suspended.',
                'reason' => $user->ban_reason,
            ], 403);
        }

        return $next($request);
    }
}
