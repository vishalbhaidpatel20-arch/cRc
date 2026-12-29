<?php

$logo = $company->logoUrl();
$props['class'] = $class;
$props['logo'] = $logo ? 'has-logo' : '';
$props['showLogo'] = (bool) ($logo);
if ($props['showLogo']) {
    $props['logo2'] = $logo;
} else {
    $props['name'] = strtoupper(mb_substr($company->name, 0, 1));
}
