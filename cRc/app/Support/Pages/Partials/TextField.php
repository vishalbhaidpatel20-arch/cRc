<?php

$props['label'] = $label;
$props['required'] = ($required ?? false) ? ' *' : '';
$props['name'] = $name;
$props['type'] = $type ?? 'text';
$props['inputValue'] = old($name, $value);
$props['required2'] = (bool) ($required ?? false);
$props['maxlength'] = $maxlength ?? null;
$props['placeholder'] = $placeholder ?? null;
$props['errorName'] = (bool) ($errors->has($name));
if ($props['errorName']) {
    $message = $errors->first($name);
    $props['message'] = $message;
}
