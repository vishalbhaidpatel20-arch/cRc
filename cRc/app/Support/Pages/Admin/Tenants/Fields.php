<?php

$centralDomain = config('tenancy.central_domain', 'localhost');
$subdomainValue = old('subdomain', '');
$domainSuffix = '.'.$centralDomain;
if ($subdomainValue !== '' && str_ends_with(strtolower($subdomainValue), strtolower($domainSuffix))) {
    $subdomainValue = substr($subdomainValue, 0, -strlen($domainSuffix));
}
$props['inputName'] = old('name');
$props['errorName'] = (bool) ($errors->has('name'));
if ($props['errorName']) {
    $message = $errors->first('name');
    $props['message'] = $message;
}
$props['inputOwnerName'] = old('owner_name');
$props['errorOwnerName'] = (bool) ($errors->has('owner_name'));
if ($props['errorOwnerName']) {
    $message = $errors->first('owner_name');
    $props['message2'] = $message;
}
$props['inputOwnerEmail'] = old('owner_email');
$props['errorOwnerEmail'] = (bool) ($errors->has('owner_email'));
if ($props['errorOwnerEmail']) {
    $message = $errors->first('owner_email');
    $props['message3'] = $message;
}
$props['errorPassword'] = (bool) ($errors->has('password'));
if ($props['errorPassword']) {
    $message = $errors->first('password');
    $props['message4'] = $message;
}
$props['errorPasswordConfirmation'] = (bool) ($errors->has('password_confirmation'));
if ($props['errorPasswordConfirmation']) {
    $message = $errors->first('password_confirmation');
    $props['message5'] = $message;
}
$props['subdomainValue'] = $subdomainValue;
$props['centralDomain'] = $centralDomain;
$props['errorSubdomain'] = (bool) ($errors->has('subdomain'));
if ($props['errorSubdomain']) {
    $message = $errors->first('subdomain');
    $props['message6'] = $message;
}
$props['selected'] = (bool) (old('plan', 'complete') === 'support');
$props['selected2'] = (bool) (old('plan', 'complete') === 'crm');
$props['selected3'] = (bool) (old('plan', 'complete') === 'complete');
$props['errorPlan'] = (bool) ($errors->has('plan'));
if ($props['errorPlan']) {
    $message = $errors->first('plan');
    $props['message7'] = $message;
}
