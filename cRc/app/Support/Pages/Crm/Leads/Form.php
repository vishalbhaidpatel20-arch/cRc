<?php

$editing = $lead->exists;
$props['title'] = $editing ? 'Edit lead' : 'New lead';
$props['editing'] = $editing ? 'Edit lead' : 'New lead';
$props['crmLeadsUpdateUrl'] = $editing ? route('crm.leads.update', $lead) : route('crm.leads.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
}
$props['fields'] = self::data('crm.leads._fields', get_defined_vars());
$props['editing2'] = $editing ? 'Save changes' : 'Create lead';
$props['crmLeadsIndexUrl'] = route('crm.leads.index');
