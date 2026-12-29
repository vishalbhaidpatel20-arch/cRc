<?php

$max = max(1, collect($rows)->max('value'));
$sum = collect($rows)->sum('value');
$props['showSum'] = (bool) ($sum === 0);
if ($props['showSum']) {
    $props['empty'] = $empty ?? 'Nothing here yet.';
} else {
    $props['detailRows'] = [];
    foreach ($rows as $r) {
        $item1 = [];
        $tag = ! empty($r['href']) ? 'a' : 'div';
        $item1['tag'] = $tag;
        $item1['href'] = (! empty($r['href'])) ? ($r['href']) : null;
        $item1['label'] = $r['label'];
        $item1['max'] = round($r['value'] / $max * 100);
        $item1['color'] = $r['color'];
        $item1['value'] = $r['value'];
        $props['detailRows'][] = $item1;
    }
}
