<?php

$current = array_key_exists(request('tab'), $tabs) ? request('tab') : array_key_first($tabs);
$props['tabsRows'] = [];
foreach ($tabs as $key => $label) {
    $item1 = [];
    $item1['name'] = $name;
    $item1['name2'] = $name;
    $item1['key'] = $key;
    $item1['key2'] = $key;
    $item1['checked'] = (bool) ($current === $key);
    $props['tabsRows'][] = $item1;
}
$props['tabsRows2'] = [];
foreach ($tabs as $key => $label) {
    $item1 = [];
    $item1['name3'] = $name;
    $item1['key3'] = $key;
    $item1['label'] = $label;
    $props['tabsRows2'][] = $item1;
}
