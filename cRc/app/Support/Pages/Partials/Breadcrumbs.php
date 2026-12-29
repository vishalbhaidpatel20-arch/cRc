<?php

use App\Models\CrmActivity;
use App\Models\Ticket;
use Illuminate\Support\Str;

$route = request()->route();
$name = $route?->getName();
$to = fn (string $label, ?string $url = null) => ['label' => $label, 'url' => $url];

$company = $route?->parameter('company');
$contact = $route?->parameter('contact');
$ticket = $route?->parameter('ticket');
$user = $route?->parameter('user');
$template = $route?->parameter('template');

$companies = $to('Companies', route('companies.index'));
$companyStep = fn ($c) => $to($c->name, route('companies.show', $c));
$contactTrail = fn ($c) => [$companies, $companyStep($c->company), $to($c->full_name, route('contacts.show', $c))];
$ticketTrail = fn ($t) => [$companies, $companyStep($t->company), $to($t->contact->full_name, route('contacts.show', $t->contact)), $to($t->ticket_no, route('tickets.show', $t))];
$users = $to('Users', auth()->user()->isAdmin() ? route('admin.users.index') : null);
$status = in_array(request()->query('status'), Ticket::STATUSES, true) ? Ticket::statusLabel(request()->query('status')) : (request()->query('status') === 'all' ? 'All' : null);

// CRM modules built the same way: CRM › Accounts › Acme › Edit (and Deals › Pipeline board, Tasks, Calendar...).
$crm = $to('CRM', route('crm.dashboard'));
$crmTrail = null;
$crmNames = ['accounts' => 'Accounts', 'contacts' => 'Contacts', 'deals' => 'Deals', 'campaigns' => 'Campaigns',
    'tasks' => 'Tasks', 'meetings' => 'Meetings', 'calls' => 'Calls', 'calendar' => 'Calendar', 'notifications' => 'Notifications'];
if ($name && preg_match('/^crm\.(accounts|contacts|deals|campaigns|tasks|meetings|calls|calendar|notifications)\.(index|create|show|edit|board)$/', $name, $m)) {
    $list = $to($crmNames[$m[1]], $m[2] === 'index' ? null : route('crm.'.$m[1].'.index'));
    $record = $route->parameter(Str::singular($m[1]));
    $crmTrail = match ($m[2]) {
        'index' => [$crm, $list],
        'create' => [$crm, $list, $to('New '.Str::singular(strtolower($crmNames[$m[1]])))],
        'board' => [$crm, $list, $to('Pipeline board')],
        'show' => [$crm, $list, $to($record->name)],
        'edit' => [$crm, $list, $to($record->name, route('crm.'.$m[1].'.show', $record)), $to('Edit')],
    };
}

if ($name === 'crm.activities.show') {
    $activity = $route->parameter('activity');
    $slug = array_search($activity->kind, CrmActivity::PLANNED_KINDS, true) ?: 'tasks';
    $crmTrail = [$crm, $to($crmNames[$slug], route('crm.'.$slug.'.index')), $to($activity->title)];
}

$trail = match ($name) {
    'companies.index' => [$companies],
    'companies.show' => [$companies, $companyStep($company)],
    'companies.create' => [$companies, $to('New company')],
    'companies.edit' => [$companies, $companyStep($company), $to('Edit')],
    'contacts.index' => [$to('Contacts')],
    'contacts.show' => $contactTrail($contact),
    'contacts.create' => [$to('Contacts', route('contacts.index')), $to('New contact')],
    'contacts.edit' => [...$contactTrail($contact), $to('Edit')],
    'tickets.index' => array_values(array_filter([$to('Tickets', route('tickets.index')), $status ? $to($status) : null])),
    'tickets.show' => $ticketTrail($ticket),
    'tickets.create' => [$to('Tickets', route('tickets.index')), $to('New ticket')],
    'tickets.edit' => [...$ticketTrail($ticket), $to('Edit')],
    'interactions.index' => [$to('Conversations')],
    'calendar.index' => [$to('Calendar')],
    'notifications.index' => [$to('Notifications')],
    'account.show' => [$to('My profile')],
    'templates.index' => [$to('Templates')],
    'templates.create' => [$to('Templates', route('templates.index')), $to('New template')],
    'templates.edit' => [$to('Templates', route('templates.index')), $to($template->name), $to('Edit')],
    'admin.users.index' => [$users],
    'admin.users.create' => [$users, $to('New agent')],
    'admin.profile-requests.index' => [$users, $to('Profile requests')],
    'admin.users.show' => [$users, $to($user->full_name)],
    'admin.progress' => [$to('Team progress')],
    'admin.modules.index' => [$to('Modules')],
    'admin.tenants.index' => [$to('Tenants')],
    'admin.tenants.create' => [$to('Tenants', route('admin.tenants.index')), $to('New tenant')],
    'admin.tenants.domain.edit' => [$to('Tenants', route('admin.tenants.index')), $to($route->parameter('tenant')->name), $to('Domain')],
    'crm.dashboard' => [$to('CRM')],
    'crm.leads.index' => [$to('CRM', route('crm.dashboard')), $to('Leads')],
    'crm.leads.create' => [$to('CRM', route('crm.dashboard')), $to('Leads', route('crm.leads.index')), $to('New lead')],
    'crm.leads.show' => [$to('CRM', route('crm.dashboard')), $to('Leads', route('crm.leads.index')), $to($route->parameter('lead')->name)],
    'crm.reports.owners' => [$to('CRM', route('crm.dashboard')), $to('Leads', route('crm.leads.index')), $to('Owner report')],
    'crm.leads.edit' => [$to('CRM', route('crm.dashboard')), $to('Leads', route('crm.leads.index')), $to($route->parameter('lead')->name, route('crm.leads.show', $route->parameter('lead'))), $to('Edit')],
    'search' => [$to('Search')],
    'setup' => [$to('Setup')],
    'setup.import.index' => [$to('Setup', route('setup')), $to('Import')],
    default => $crmTrail ?? [],   // the CRM modules above; the dashboard itself and anything unlisted: no path
};
$props['showTrail'] = (bool) ($trail);
if ($props['showTrail']) {
    $props['homeRoute'] = route(auth()->user()->homeRoute());
    $props['trailRows'] = [];
    foreach ($trail as $index => $step) {
        $item1 = [];
        $item1['showLast'] = (bool) ($index === array_key_last($trail));
        if ($item1['showLast']) {
            $item1['label'] = $step['label'];
        } else {
            $item1['showUrl'] = (bool) ($step['url']);
            if ($item1['showUrl']) {
                $item1['url'] = $step['url'];
                $item1['label2'] = $step['label'];
            } else {
                $item1['label3'] = $step['label'];
            }
        }
        $props['trailRows'][] = $item1;
    }
}
