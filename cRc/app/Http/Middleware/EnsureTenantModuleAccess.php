<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantModuleAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! tenancy()->initialized) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $commonPaths = [
            '',
            'login',
            'logout',
            'api/login',
            'api/logout',
            'api/me',
            'account',
            'setup',
            'setup/import',
        ];

        $isCommonPath = in_array($path, $commonPaths, true)
            || str_starts_with($path, 'account/')
            || str_starts_with($path, 'setup/import/')
            || preg_match('#^admin/(users|profile-requests)(/|$)#', $path) === 1;

        if ($isCommonPath) {
            return $next($request);
        }

        $module = $path === 'search'
            ? (strtolower((string) $request->query('module')) === 'crm' ? 'crm' : 'support')
            : (preg_match('#^(?:api/)?crm(?:/|$)#', $path) === 1 ? 'crm' : 'support');
        $plan = tenant('plan') ?: 'complete';

        abort_unless($plan === 'complete' || $plan === $module, Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
