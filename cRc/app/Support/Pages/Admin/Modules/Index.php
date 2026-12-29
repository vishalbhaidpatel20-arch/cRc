<?php

$props['title'] = 'Modules';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['adminModulesStoreUrl'] = route('admin.modules.store');
$props['csrf_token'] = csrf_token();
$props['inputName'] = old('name');
$props['inputDescription'] = old('description');
$props['errorName'] = (bool) ($errors->has('name'));
if ($props['errorName']) {
    $message = $errors->first('name');
    $props['message'] = $message;
}
$props['modulesRows'] = [];
foreach ($modules as $m) {
    $item1 = [];
    $item1['module_id'] = $m->module_id;
    $item1['module_id2'] = $m->module_id;
    $item1['name'] = $m->name;
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'module', 'id' => $m->module_id]) + get_defined_vars());
    $item1['module_id3'] = $m->module_id;
    $item1['description'] = $m->description;
    $item1['contacts_count'] = $m->contacts_count;
    $item1['module_id4'] = $m->module_id;
    $props['modulesRows'][] = $item1;
}
$props['modulesRows2'] = [];
foreach ($modules as $m) {
    $item1 = [];
    $item1['module_id5'] = $m->module_id;
    $item1['adminModulesUpdateUrl'] = route('admin.modules.update', $m);
    $item1['csrf_token'] = csrf_token();
    $props['modulesRows2'][] = $item1;
}
