<?php

$props['inputFullName'] = old('full_name');
$props['errorFullName'] = (bool) ($errors->has('full_name'));
if ($props['errorFullName']) {
    $message = $errors->first('full_name');
    $props['message'] = $message;
}
$props['inputEmail'] = old('email');
$props['errorEmail'] = (bool) ($errors->has('email'));
if ($props['errorEmail']) {
    $message = $errors->first('email');
    $props['message2'] = $message;
}
$props['inputPhone'] = old('phone');
$props['errorPhone'] = (bool) ($errors->has('phone'));
if ($props['errorPhone']) {
    $message = $errors->first('phone');
    $props['message3'] = $message;
}
$props['inputWhatsappNo'] = old('whatsapp_no');
$props['errorWhatsappNo'] = (bool) ($errors->has('whatsapp_no'));
if ($props['errorWhatsappNo']) {
    $message = $errors->first('whatsapp_no');
    $props['message4'] = $message;
}
$props['inputDesignation'] = old('designation');
$props['errorDesignation'] = (bool) ($errors->has('designation'));
if ($props['errorDesignation']) {
    $message = $errors->first('designation');
    $props['message5'] = $message;
}
$props['inputDepartment'] = old('department');
$props['errorDepartment'] = (bool) ($errors->has('department'));
if ($props['errorDepartment']) {
    $message = $errors->first('department');
    $props['message6'] = $message;
}
$props['errorPassword'] = (bool) ($errors->has('password'));
if ($props['errorPassword']) {
    $message = $errors->first('password');
    $props['message7'] = $message;
}
$props['selected'] = (bool) (old('all_companies', '1') == '1');
$props['selected2'] = (bool) (old('all_companies') === '0');
$props['companiesRows'] = [];
foreach ($companies as $c) {
    $item1 = [];
    $item1['company_id'] = $c->company_id;
    $item1['checked'] = (bool) (in_array($c->company_id, old('companies', [])));
    $item1['name'] = $c->name;
    $props['companiesRows'][] = $item1;
}
$props['errorCompanies'] = (bool) ($errors->has('companies'));
if ($props['errorCompanies']) {
    $message = $errors->first('companies');
    $props['message8'] = $message;
}
