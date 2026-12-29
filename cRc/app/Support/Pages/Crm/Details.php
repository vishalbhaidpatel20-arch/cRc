<?php

use Illuminate\Support\HtmlString;

$props['rows'] = count($rows);
$props['detailRows'] = [];
foreach ($rows as $label => $value) {
    $item1 = [];
    $item1['label'] = $label;
    $item1['html'] = $value instanceof HtmlString ? $value->toHtml() : null;
    $item1['value'] = $item1['html'] !== null ? null : ($value === null || $value === '' ? '—' : $value);
    $props['detailRows'][] = $item1;
}
