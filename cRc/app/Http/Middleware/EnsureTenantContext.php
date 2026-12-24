<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $centralDomains = array_map('strtolower', config('tenancy.central_domains', []));

        abort_if(in_array($host, $centralDomains, true), 404);
        abort_unless(tenancy()->initialized && tenant() !== null, 404);

        return $next($request);
    }
}
