<?php

$editing = $record->exists;
$heading = ($editing ? 'Edit ' : 'New ').$singular;
$props['title'] = ucfirst($heading);
$props['heading'] = ucfirst($heading);
$props['formType'] = $slug;
$props['crmUrl'] = $editing ? route('crm.'.$slug.'.update', $record) : route('crm.'.$slug.'.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
    $props['modal'] = self::data('components.modal', [
        'id' => 'crm-record-edit-modal',
        'marker' => $singular.'-edit-'.$record->getKey(),
        'title' => 'Edit '.$singular,
        'action' => $props['crmUrl'],
        'method' => 'PUT',
        'submit' => 'Save changes',
    ] + get_defined_vars());
}
$props['showSlug'] = (bool) ($slug === 'accounts');
if ($props['showSlug']) {
    $props['fields'] = self::data('crm.accounts._fields', get_defined_vars());
}
$props['showSlug2'] = (bool) ($slug === 'campaigns');
if ($props['showSlug2']) {
    $props['fields2'] = self::data('crm.campaigns._fields', get_defined_vars());
}
$props['showSlug3'] = (bool) ($slug === 'contacts');
if ($props['showSlug3']) {
    $props['fields3'] = self::data('crm.contacts._fields', get_defined_vars());
}
$props['showSlug4'] = (bool) ($slug === 'deals');
if ($props['showSlug4']) {
    $props['fields4'] = self::data('crm.deals._fields', get_defined_vars());
}
$props['editing'] = $editing ? 'Save changes' : 'Create '.$singular;
$props['crmUrl2'] = $editing ? route('crm.'.$slug.'.show', $record) : route('crm.'.$slug.'.index');
