<?php

use App\Support\UserTime;
use Illuminate\Support\HtmlString;

$props['title'] = $record->name;
$props['listUrl'] = route('crm.accounts.index');
$props['previousAccountUrl'] = $adjacentAccounts[0] ? route('crm.accounts.show', $adjacentAccounts[0]->crm_account_id) : null;
$props['nextAccountUrl'] = $adjacentAccounts[1] ? route('crm.accounts.show', $adjacentAccounts[1]->crm_account_id) : null;
$props['name'] = $record->name;
$props['owner'] = $record->owner?->full_name ?? '—';
$props['website'] = $record->website;
$props['accountEmail'] = $record->email;
$props['accountPhone'] = $record->phone;
$props['industry'] = $record->industry ?: '—';
$props['showIsActive'] = (bool) (! ($record->is_active));
$props['canRecord'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord']) {
    $props['crmAccountsEditUrl'] = route('crm.accounts.edit', $record);
}
$props['toggle'] = self::data('crm._toggle', (['route' => 'crm.accounts.active']) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['details'] = self::data('crm._details', (['rows' => [
    'Account owner' => $record->owner?->full_name,
    'Account name' => $record->name,
    'Industry' => $record->industry,
    'Website' => $record->website ? new HtmlString('<a href="'.e($record->website).'" target="_blank" rel="noopener">'.e($record->website).'</a>') : null,
    'Email' => $record->email ? new HtmlString('<a href="mailto:'.e($record->email).'">'.e($record->email).'</a>') : null,
    'Phone' => $record->phone ? new HtmlString('<a href="tel:'.e($record->phone).'">'.e($record->phone).'</a>') : null,
    'City' => trim($record->city.($record->country ? ', '.$record->country : ''), ', '),
    'Added' => $record->created_at?->format('d M Y'),
]]) + get_defined_vars());
$props['showIsActive2'] = (bool) ($record->is_active);
if ($props['showIsActive2']) {
    $props['crmContactsIndexUrl'] = route('crm.contacts.index', ['new' => 1, 'account_id' => $record->crm_account_id]);
}
$props['contactsRows'] = [];
foreach ($contacts as $c) {
    $item1 = [];
    $item1['crmContactsShowUrl'] = route('crm.contacts.show', $c);
    $item1['name'] = $c->name;
    $item1['showIsActive'] = (bool) (! ($c->is_active));
    $item1['designation'] = $c->designation;
    $item1['email'] = $c->email;
    $item1['phone'] = $c->phone;
    $item1['mobile'] = $c->mobile;
    $item1['fax'] = $c->fax;
    $props['contactsRows'][] = $item1;
}
$props['contactCount'] = count($props['contactsRows']);
$props['dealCount'] = $deals->count();
$props['activityCount'] = $activities->count();
$props['activityRows'] = [];
foreach ($activities as $activity) {
    $eventDate = UserTime::local($activity->occurred_at ?? $activity->due_at, UserTime::zone(request()));
    $props['activityRows'][] = ['id' => $activity->crm_activity_id, 'title' => $activity->title, 'body' => $activity->body,
        'kind' => ucfirst($activity->kind), 'status' => ucfirst($activity->status),
        'date' => $eventDate->format('d M Y, H:i'), 'dateLabel' => $eventDate->format('d/m/Y'),
        'timeLabel' => $eventDate->format('h:i A'), 'sortKey' => $eventDate->getTimestamp(), 'owner' => $activity->user?->full_name];
}
$props['showIsActive3'] = (bool) ($record->is_active);
if ($props['showIsActive3']) {
    $props['crmDealsIndexUrl'] = route('crm.deals.index', ['new' => 1, 'account_id' => $record->crm_account_id]);
}
$props['mini'] = self::data('crm.deals._mini', (['deals' => $deals]) + get_defined_vars());
$props['activities'] = self::data('crm._activities', get_defined_vars());
$props['canRecord2'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'account-edit', 'marker' => 'company-edit', 'title' => 'Edit account', 'action' => route('crm.accounts.update', $record), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['fields'] = self::data('crm.accounts._fields', (['scope' => 'company-edit']) + get_defined_vars());
}
