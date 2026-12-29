<?php

use Illuminate\Support\Arr;

$props['title'] = 'Contacts';
$isAdmin = auth()->user()->isAdmin();
$highlight = session('highlight');
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['contactsCreateUrl'] = route('contacts.create');
}
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = request('q');
$props['companiesRows'] = [];
foreach ($companies as $c) {
    $item1 = [];
    $item1['company_id'] = $c->company_id;
    $item1['selected'] = (bool) (request('company_id') == $c->company_id);
    $item1['name'] = $c->name;
    $props['companiesRows'][] = $item1;
}
$props['selected'] = (bool) ($status === 'active');
$props['selected2'] = (bool) ($status === 'inactive');
$props['selected3'] = (bool) ($status === 'all');
$props['phone'] = request('phone');
$props['email'] = request('email');
$props['contactedChoicesRows'] = [];
foreach ($contactedChoices as $value => $label) {
    $item1 = [];
    $item1['value'] = $value;
    $item1['selected2'] = (bool) ($contacted === $value);
    $item1['label'] = $label;
    $props['contactedChoicesRows'][] = $item1;
}
$props['contactsRows'] = [];
foreach ($contacts as $ct) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $ct->contact_id]);
    $item1['contact_id'] = $ct->contact_id;
    $item1['contactsShowUrl'] = route('contacts.show', $ct);
    $item1['full_name'] = $ct->full_name;
    $item1['showIsPrimary'] = (bool) ($ct->is_primary);
    $item1['showHighlight'] = (bool) ($highlight === $ct->contact_id);
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'contact', 'id' => $ct->contact_id]) + get_defined_vars());
    $item1['companiesShowUrl'] = route('companies.show', $ct->company);
    $item1['name2'] = $ct->company->name;
    $item1['position'] = $ct->position;
    $item1['phone'] = $ct->phone;
    $item1['email'] = $ct->email;
    $item1['formattedDate'] = $ct->last_contacted_at?->format('d M Y') ?? 'Never';
    $item1['is_active'] = $ct->is_active ? 'on' : 'off';
    $item1['is_active2'] = $ct->is_active ? 'Active' : 'Inactive';
    $props['contactsRows'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $contacts]) + get_defined_vars());
$props['showIsAdmin2'] = (bool) ($isAdmin);
if ($props['showIsAdmin2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'contact-modal', 'marker' => 'contact', 'title' => 'New contact', 'action' => route('contacts.store'), 'submit' => 'Create contact', 'wide' => true, 'open' => request()->boolean('new')]));
    $props['fields'] = self::data('contacts._fields', (['contact' => $newContact, 'companies' => $formCompanies]) + get_defined_vars());
}
