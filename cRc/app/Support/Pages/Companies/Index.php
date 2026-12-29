<?php

use App\Models\Company;
use Illuminate\Support\Arr;

$props['title'] = 'Companies';
$isAdmin = auth()->user()->isAdmin();
$highlight = session('highlight');
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['companiesCreateUrl'] = route('companies.create');
}
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = request('q');
$props['selected'] = (bool) ($status === 'active');
$props['selected2'] = (bool) ($status === 'inactive');
$props['selected3'] = (bool) ($status === 'all');
$props['industriesRows'] = [];
foreach (['city' => 'All cities', 'industry' => 'All industries'] as $field => $any) {
    $item1 = [];
    $item1['field'] = $field;
    $item1['field2'] = ucfirst($field);
    $item1['any'] = $any;
    $item1['fieldRows'] = [];
    foreach ($filterValues[$field] as $value) {
        $item2 = [];
        $item2['value'] = $value;
        $item2['selected'] = (bool) ($filters[$field] === $value);
        $item2['value2'] = $value;
        $item1['fieldRows'][] = $item2;
    }
    $props['industriesRows'][] = $item1;
}
$props['companiesRows'] = [];
foreach ($companies as $c) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $c->company_id]);
    $item1['company_id'] = $c->company_id;
    $item1['company_code'] = $c->company_code;
    $item1['companyLogo'] = self::data('partials.company-logo', (['company' => $c, 'class' => 'cl-ava']) + get_defined_vars());
    $item1['companiesShowUrl'] = route('companies.show', $c);
    $item1['name'] = $c->name;
    $item1['showHighlight'] = (bool) ($highlight === $c->company_id);
    $item1['showEmail'] = (bool) ($c->email);
    if ($item1['showEmail']) {
        $item1['email'] = $c->email;
    }
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'company', 'id' => $c->company_id]) + get_defined_vars());
    $item1['industry'] = $c->industry;
    $item1['city'] = $c->city;
    $item1['contacts_count'] = $c->contacts_count;
    $item1['new_tickets_count'] = $c->new_tickets_count;
    $item1['working_tickets_count'] = $c->working_tickets_count;
    $item1['waiting_tickets_count'] = $c->waiting_tickets_count;
    $item1['open_tickets_count'] = $c->tickets_count - $c->open_tickets_count;
    $item1['tickets_count'] = $c->tickets_count;
    $item1['is_active'] = $c->is_active ? 'st-resolved' : 'late';
    $item1['is_active2'] = $c->is_active ? 'Active' : 'Inactive';
    $props['companiesRows'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $companies]) + get_defined_vars());
$props['showIsAdmin2'] = (bool) ($isAdmin);
if ($props['showIsAdmin2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'company-modal', 'marker' => 'company', 'title' => 'New company', 'action' => route('companies.store'), 'submit' => 'Create company', 'note' => 'The company code (CMP001, CMP002...) is generated automatically.', 'open' => request()->boolean('new')]));
    $props['fields'] = self::data('companies._fields', (['company' => new Company]) + get_defined_vars());
}
