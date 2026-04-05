<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsEntitled
{
    /**
     * Handle an incoming request.
     *
     * Usage: Route::middleware('entitled:premium')
     *        Route::middleware('entitled:premium,gold')  // any-of logic
     *
     * Checks if the authenticated user has ANY of the specified entitlements.
     * Entitlement names are semantic gate names resolved via config/revenuecat.php.
     *
     * Returns 403 with redirect signal for unauthenticated or unentitled users.
     * The SPA Axios interceptor handles the redirect to /upgrade.
     *
     * @param  string  ...$entitlements  Comma-separated entitlement gate names
     */
    public function handle(Request $request, Closure $next, string ...$entitlements): Response
    {
        // Paid mode gate: when disabled, all authenticated users bypass entitlement checks (D-07)
        if (! config('app.paid_mode')) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user) {
            return response()->json([
                'error' => 'unauthenticated',
                'message' => 'Authentication required.',
            ], 401);
        }

        // Any-of logic: pass if user has ANY of the listed entitlements (D-13)
        foreach ($entitlements as $entitlement) {
            if ($user->hasEntitlement($entitlement)) {
                return $next($request);
            }
        }

        return response()->json([
            'error' => 'subscription_required',
            'message' => 'An active subscription is required to access this resource.',
            'redirect' => '/upgrade',
        ], 403);
    }
}
