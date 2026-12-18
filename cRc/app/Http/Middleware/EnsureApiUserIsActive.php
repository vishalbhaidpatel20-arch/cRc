<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API twin of EnsureUserIsActive: a token whose user was deactivated stops working (it is revoked), with a 403
 * instead of a redirect to the login page.
 */
class EnsureApiUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            $user->currentAccessToken()?->delete();

            return ApiResponse::envelope(false, 'Your account has been deactivated.', null, null, 403);
        }

        return $next($request);
    }
}
