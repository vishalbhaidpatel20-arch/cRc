<?php

use App\Support\UserTime;
use Illuminate\Support\HtmlString;

$props['title'] = $record->name;
$props['listUrl'] = route('crm.contacts.index');
$props['previousContactUrl'] = $adjacentContacts[0] ? route('crm.contacts.show', $adjacentContacts[0]->crm_contact_id) : null;
$props['nextContactUrl'] = $adjacentContacts[1] ? route('crm.contacts.show', $adjacentContacts[1]->crm_contact_id) : null;
$props['name'] = $record->name;
$props['owner'] = $record->owner?->full_name ?? '—';
$props['accountName'] = $record->account?->name ?? '—';
$props['showIsActive'] = (bool) (! ($record->is_active));
$props['showPhone'] = (bool) ($record->phone);
if ($props['showPhone']) {
    $props['phone'] = $record->phone;
}
$props['showEmail'] = (bool) ($record->email);
if ($props['showEmail']) {
    $props['email'] = $record->email;
}
$props['showWhatsapp'] = (bool) ($record->whatsapp);
if ($props['showWhatsapp']) {
    $props['whatsapp'] = preg_replace('/\D/', '', $record->whatsapp);
}
$props['canRecord'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord']) {
    $props['crmContactsEditUrl'] = route('crm.contacts.edit', $record);
}
$props['toggle'] = self::data('crm._toggle', (['route' => 'crm.contacts.active']) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['details'] = self::data('crm._details', (['rows' => [
    'Account' => $record->account ? new HtmlString('<a href="'.e(route('crm.accounts.show', $record->account)).'">'.e($record->account->name).'</a>') : null,
    'Designation' => $record->designation,
    'Department' => $record->department,
    'Email' => $record->email,
    'Phone' => $record->phone,
    'WhatsApp' => $record->whatsapp,
    'Last contacted' => $record->last_contacted_at ? UserTime::local($record->last_contacted_at, UserTime::zone(request()))->format('d M Y, H:i') : 'Never',
    'Owner' => $record->owner?->full_name,
]]) + get_defined_vars());
$props['mini'] = self::data('crm.deals._mini', (['deals' => $deals]) + get_defined_vars());
$props['activities'] = self::data('crm._activities', get_defined_vars());
$props['canRecord2'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'contact-edit', 'marker' => 'contact-edit', 'title' => 'Edit contact', 'action' => route('crm.contacts.update', $record), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['fields'] = self::data('crm.contacts._fields', (['scope' => 'contact-edit']) + get_defined_vars());
}
