<?php

use App\Models\Tenant;
use Illuminate\Support\Arr;

$props['title'] = 'Tenants';
$highlight = session('highlight');
$props['adminTenantsCreateUrl'] = route('admin.tenants.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['tenantsRows'] = [];
foreach ($tenants as $tenant) {
    $item1 = [];
    $domain = $tenant->domains->first()?->domain;
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $tenant->id]);
    $item1['name'] = $tenant->name;
    $item1['showHighlight'] = (bool) ($highlight === $tenant->id);
    $item1['showDomain'] = (bool) ($domain);
    if ($item1['showDomain']) {
        $item1['isSecure'] = (request()->isSecure() ? 'https' : 'http').'://'.$domain;
        $item1['domain'] = $domain;
    } else {
    }
    $item1['adminTenantsDomainEditUrl'] = route('admin.tenants.domain.edit', $tenant);
    $item1['domain2'] = $domain ? 'Edit' : 'Configure';
    $item1['plan'] = $tenant->plan ? ucfirst($tenant->plan) : 'Not set';
    $item1['status'] = $tenant->status === Tenant::STATUS_ACTIVE ? 'green' : 'late';
    $item1['status2'] = ucfirst($tenant->status);
    $item1['formattedDate'] = $tenant->created_at?->format('d M Y');
    $props['tenantsRows'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $tenants]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'tenant-modal', 'marker' => 'tenant', 'title' => 'New tenant', 'action' => route('admin.tenants.store'), 'submit' => 'Create tenant', 'note' => 'The tenant database and migrations are created automatically.', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('admin.tenants._fields', get_defined_vars());
