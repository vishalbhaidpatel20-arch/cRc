<?php

use App\Models\MessageTemplate;

$editing = $template->exists;
$props['title'] = $editing ? 'Edit template' : 'New template';
$props['editing'] = $editing ? 'Edit template' : 'New template';
$props['placeholders'] = [];
foreach (MessageTemplate::PLACEHOLDERS as $key => $desc) {
    $item1 = [];
    $item1['key'] = MessageTemplate::token($key);
    $item1['desc'] = $desc;
    $item1['showLast'] = (bool) ($key !== array_key_last(MessageTemplate::PLACEHOLDERS));
    $props['placeholders'][] = $item1;
}
$props['templatesUpdateUrl'] = $editing ? route('templates.update', $template) : route('templates.store');
$props['csrf_token'] = csrf_token();
$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
}
$props['fields'] = self::data('templates._fields', get_defined_vars());
$props['editing2'] = $editing ? 'Save changes' : 'Create template';
$props['templatesIndexUrl'] = route('templates.index');
