<?php

use Illuminate\Support\Arr;

$ticketIcon = '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>';
$isAdminUser = auth()->user()->isAdmin();
$isTenantContext = tenancy()->initialized;
$tenantPlan = $isTenantContext ? (tenant('plan') ?: 'complete') : 'complete';
$showSupportModule = ! $isTenantContext || in_array($tenantPlan, ['support', 'complete'], true);
$showCrmModule = ! $isTenantContext || in_array($tenantPlan, ['crm', 'complete'], true);
// Components a module opens beside it: first word match on the module name wins. "url" is null while a component has
// no page yet (it shows as a faded "coming soon" tile). CRM is a separate module with its own accounts and contacts
// (user's request): every component has its own page, and none links to the support desk's pages.
$sideComponentSets = [
    '\bcrm\b' => [
        ['label' => 'Leads', 'url' => route('crm.leads.index'), 'on' => request()->routeIs('crm.leads.*'), 'c' => '#d9480f', 'bg' => '#ffe8d9', 'icon' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>'],
        ['label' => 'Contacts', 'url' => route('crm.contacts.index'), 'on' => request()->routeIs('crm.contacts.*'), 'c' => '#1d6fc4', 'bg' => '#e1efff', 'icon' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>'],
        ['label' => 'Accounts', 'url' => route('crm.accounts.index'), 'on' => request()->routeIs('crm.accounts.*'), 'c' => '#5B4BDB', 'bg' => '#ece9ff', 'icon' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>'],
        ['label' => 'Deals', 'url' => route('crm.deals.index'), 'on' => request()->routeIs('crm.deals.*'), 'c' => '#0b7a4b', 'bg' => '#e1f5ea', 'icon' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
        ['label' => 'Tasks', 'url' => route('crm.tasks.index'), 'on' => request()->routeIs('crm.tasks.*'), 'c' => '#b26b00', 'bg' => '#fff1d6', 'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m8.5 12 2.5 2.5 4.5-5"/>'],
        ['label' => 'Meetings', 'url' => route('crm.meetings.index'), 'on' => request()->routeIs('crm.meetings.*'), 'c' => '#0b7285', 'bg' => '#dff4f7', 'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>'],
        ['label' => 'Calls', 'url' => route('crm.calls.index'), 'on' => request()->routeIs('crm.calls.*'), 'c' => '#2f9e44', 'bg' => '#e3f6e7', 'icon' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'],
        ['label' => 'Campaigns', 'url' => route('crm.campaigns.index'), 'on' => request()->routeIs('crm.campaigns.*'), 'c' => '#c2255c', 'bg' => '#fde4ee', 'icon' => '<path d="M3 11v3l14 5V6z"/><path d="M17 9a4 4 0 0 1 0 6"/><path d="M6 15v4"/>'],
    ],
];
if ($isAdminUser && $isTenantContext && $tenantPlan === 'crm') {
    array_unshift($sideComponentSets['\bcrm\b'], [
        'label' => 'Users',
        'url' => route('admin.users.index'),
        'on' => request()->routeIs('admin.users.*', 'admin.profile-requests.*'),
        'c' => '#c2255c',
        'bg' => '#fde4ee',
        'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
    ]);
}
$sideParts = function (string $name) use ($sideComponentSets) {
    foreach ($sideComponentSets as $pattern => $set) {
        if (preg_match('/'.$pattern.'/i', $name)) {
            return $set;
        }
    }

    return [];
};
$supportPages = array_values(array_filter([
    ['label' => 'Tickets', 'url' => route('tickets.index'), 'on' => request()->routeIs('tickets.*'), 'c' => '#2f80ed', 'bg' => '#e1efff', 'icon' => $ticketIcon],
    ['label' => 'Companies', 'url' => route('companies.index'), 'on' => request()->routeIs('companies.*'), 'c' => '#5B4BDB', 'bg' => '#ece9ff',
        'icon' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>'],
    ['label' => 'Contacts', 'url' => route('contacts.index'), 'on' => request()->routeIs('contacts.*'), 'c' => '#1d6fc4', 'bg' => '#e1efff',
        'icon' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>'],
    $isAdminUser ? ['label' => 'Users', 'url' => route('admin.users.index'), 'on' => request()->routeIs('admin.users.*', 'admin.profile-requests.*'), 'c' => '#c2255c', 'bg' => '#fde4ee',
        'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>'] : null,
    $isAdminUser ? ['label' => 'Team progress', 'url' => route('admin.progress'), 'on' => request()->routeIs('admin.progress'), 'c' => '#0b7a4b', 'bg' => '#e1f5ea',
        'icon' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/><path d="M16 8h3v3"/>'] : null,
]));
// The Support module starts open on its own pages (ticket lists, companies, contacts, users, team progress).
$supportActive = request()->routeIs('tickets.*', 'admin.dashboard', 'agent.dashboard') || collect($supportPages)->contains('on', true);
$crmActive = request()->routeIs('crm.*');
$props['showSupportModule'] = (bool) ($showSupportModule);
if ($props['showSupportModule']) {
    $props['homeRoute'] = route(auth()->user()->homeRoute());
    $props['classes'] = Arr::toCssClasses(['side-entry', 'on' => $supportActive]);
    $props['dashboard'] = (request()->routeIs('admin.dashboard', 'agent.dashboard')) ? ('page') : null;
    $props['homeRoute2'] = route(auth()->user()->homeRoute());
    $props['supportPagesRows'] = [];
    foreach ($supportPages as $pg) {
        $item1 = [];
        $item1['classes'] = Arr::toCssClasses(['side-row', 'active' => $pg['on']]);
        $item1['on'] = ($pg['on']) ? ('true') : null;
        $item1['url'] = $pg['url'];
        $item1['label'] = $pg['label'];
        $item1['c'] = $pg['c'];
        $item1['bg'] = $pg['bg'];
        $item1['icon'] = $pg['icon'];
        $item1['label2'] = $pg['label'];
        $props['supportPagesRows'][] = $item1;
    }
}
$props['showCrmModule'] = (bool) ($showCrmModule);
if ($props['showCrmModule']) {
    $props['crmDashboardUrl'] = route('crm.dashboard');
    $props['classes2'] = Arr::toCssClasses(['side-entry', 'on' => $crmActive]);
    $props['crmActive'] = ($crmActive) ? ('page') : null;
    $props['crmLogo'] = self::data('partials.crm-logo', get_defined_vars());
    $props['crmDashboardUrl2'] = route('crm.dashboard');
    $props['crmPages'] = [];
    foreach ($sideComponentSets['\bcrm\b'] as $p) {
        $item1 = [];
        $item1['showUrl'] = (bool) ($p['url']);
        if ($item1['showUrl']) {
            $item1['classes2'] = Arr::toCssClasses(['side-link', 'active' => $p['on'] ?? false]);
            $item1['url2'] = $p['url'];
            $item1['c2'] = $p['c'];
            $item1['bg2'] = $p['bg'];
            $item1['label3'] = $p['label'];
            $item1['on2'] = ($p['on'] ?? false) ? ('page') : null;
            $item1['icon2'] = $p['icon'];
            $item1['label4'] = $p['label'];
        } else {
            $item1['c3'] = $p['c'];
            $item1['bg3'] = $p['bg'];
            $item1['label5'] = $p['label'];
            $item1['icon3'] = $p['icon'];
            $item1['label6'] = $p['label'];
        }
        $props['crmPages'][] = $item1;
    }
}
