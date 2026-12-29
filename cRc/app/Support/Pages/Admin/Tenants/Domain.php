<?php

$props['title'] = 'Tenant domain';
$centralDomain = config('tenancy.central_domain', 'localhost');
$currentSubdomain = $domain?->domain ?? '';
$suffix = '.'.$centralDomain;
if ($currentSubdomain !== '' && str_ends_with(strtolower($currentSubdomain), strtolower($suffix))) {
    $currentSubdomain = substr($currentSubdomain, 0, -strlen($suffix));
}
$props['name'] = $tenant->name;
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['adminTenantsDomainUpdateUrl'] = route('admin.tenants.domain.update', $tenant);
$props['csrf_token'] = csrf_token();
$props['inputSubdomain'] = old('subdomain', $currentSubdomain);
$props['inputSubdomain2'] = old('subdomain', $currentSubdomain) ?: 'acme';
$props['centralDomain'] = $centralDomain;
$props['errorSubdomain'] = (bool) ($errors->has('subdomain'));
if ($props['errorSubdomain']) {
    $message = $errors->first('subdomain');
    $props['message'] = $message;
}
$props['adminTenantsIndexUrl'] = route('admin.tenants.index');
