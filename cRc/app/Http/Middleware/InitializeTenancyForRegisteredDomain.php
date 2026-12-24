<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancyForRegisteredDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $centralDomains = array_map('strtolower', config('tenancy.central_domains', []));

        if (in_array($host, $centralDomains, true)) {
            return $next($request);
        }

        $domain = Domain::query()->with('tenant')->where('domain', $host)->first();

        abort_unless($domain?->tenant && $domain->tenant->status === Tenant::STATUS_ACTIVE, 404);

        tenancy()->initialize($domain->tenant);

        return $next($request);
    }
}
