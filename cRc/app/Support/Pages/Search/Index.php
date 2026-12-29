<?php

$props['title'] = 'Search';
$props['moduleName'] = $moduleName;
$props['showQ'] = (bool) (mb_strlen($q) >= 2);
if ($props['showQ']) {
    $props['q'] = $q;
    $props['showModule'] = (bool) ($module === 'crm');
}
$props['results'] = self::data('search._results', get_defined_vars());
