<?php

use Illuminate\Support\ViewErrorBag;

$errors = old('_modal') ? $errors : new ViewErrorBag;
$waiting = $pending?->proposed() ?? [];
$props['showIsAgent'] = (bool) ($user->isAgent());
$props['errorPhoto'] = (bool) ($errors->has('photo'));
if ($props['errorPhoto']) {
    $message = $errors->first('photo');
    $props['message'] = $message;
}
$props['showPhotoPath'] = (bool) ($user->photo_path);
$props['profileFields'] = [];
foreach ([
    ['full_name', 'Full name', 'text', true, 120],
    ['email', 'Email (you sign in with this)', 'email', true, 190],
    ['phone', 'Phone', 'text', false, 30],
    ['date_of_birth', 'Date of birth', 'date', false, 10],
    ['whatsapp_no', 'WhatsApp number', 'text', false, 30],
    ['designation', 'Designation', 'text', false, 100],
    ['department', 'Department', 'text', false, 100],
] as [$name, $label, $type, $required, $max]) {
    $item1 = [];
    $item1['name'] = $name;
    $item1['label'] = $label;
    $item1['name2'] = $name;
    $item1['name3'] = $name;
    $item1['type'] = $type;
    $item1['max'] = $max;
    $item1['required'] = ($required) ? 'required' : null;
    $item1['inputValue'] = old($name, array_key_exists($name, $waiting) ? $waiting[$name] : $user->{$name});
    $item1['errorName'] = (bool) ($errors->has($name));
    if ($item1['errorName']) {
        $message = $errors->first($name);
        $item1['message'] = $message;
    }
    $props['profileFields'][] = $item1;
}
$props['errorPassword'] = (bool) ($errors->has('password'));
if ($props['errorPassword']) {
    $message = $errors->first('password');
    $props['message2'] = $message;
}
$props['errorCurrentPassword'] = (bool) ($errors->has('current_password'));
if ($props['errorCurrentPassword']) {
    $message = $errors->first('current_password');
    $props['message3'] = $message;
}
