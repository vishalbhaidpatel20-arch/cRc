<?php

use Illuminate\Support\Arr;

$props['cardsRows'] = [];
foreach ($cards as $c) {
    $item1 = [];
    $item1['url'] = $c['url'];
    $item1['classes'] = Arr::toCssClasses(['crm-card', 't-'.$c['tone'], 'on' => $c['on'] ?? false]);
    $item1['on'] = ($c['on'] ?? false) ? ('page') : null;
    $item1['label'] = $c['label'];
    if (isset($c['metrics'])) {
        $item1['metrics'] = $c['metrics'];
    }
    $item1['formattedCount'] = str_pad((string) $c['count'], 2, '0', STR_PAD_LEFT);
    $props['cardsRows'][] = $item1;
}
