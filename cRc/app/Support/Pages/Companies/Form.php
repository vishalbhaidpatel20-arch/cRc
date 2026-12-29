<?php

$editing = $company->exists;
$props['title'] = $editing ? 'Edit company' : 'New company';
$props['editing'] = $editing ? 'Edit company' : 'New company';
$props['companiesUpdateUrl'] = $editing ? route('companies.update', $company) : route('companies.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
}
$props['showEditing2'] = (bool) ($editing);
if ($props['showEditing2']) {
    $props['company_code'] = $company->company_code;
} else {
}
$props['fields'] = self::data('companies._fields', get_defined_vars());
$props['editing2'] = $editing ? 'Save changes' : 'Create company';
$props['companiesShowUrl'] = $editing ? route('companies.show', $company) : route('companies.index');
