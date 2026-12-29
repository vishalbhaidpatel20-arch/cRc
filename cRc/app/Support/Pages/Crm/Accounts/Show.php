<?php

use Illuminate\Support\HtmlString;

$props['title'] = $record->name;
$props['name'] = $record->name;
$props['showIsActive'] = (bool) (! ($record->is_active));
$props['canRecord'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord']) {
    $props['crmAccountsEditUrl'] = route('crm.accounts.edit', $record);
}
$props['toggle'] = self::data('crm._toggle', (['route' => 'crm.accounts.active']) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['details'] = self::data('crm._details', (['rows' => [
    'Industry' => $record->industry,
    'Website' => $record->website ? new HtmlString('<a href="'.e($record->website).'" target="_blank" rel="noopener">'.e($record->website).'</a>') : null,
    'Email' => $record->email ? new HtmlString('<a href="mailto:'.e($record->email).'">'.e($record->email).'</a>') : null,
    'Phone' => $record->phone ? new HtmlString('<a href="tel:'.e($record->phone).'">'.e($record->phone).'</a>') : null,
    'City' => trim($record->city.($record->country ? ', '.$record->country : ''), ', '),
    'Owner' => $record->owner?->full_name,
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
    $props['contactsRows'][] = $item1;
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
