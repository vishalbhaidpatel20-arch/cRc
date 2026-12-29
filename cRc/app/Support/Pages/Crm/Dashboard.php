<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

$props['title'] = 'CRM dashboard';
$inr = fn ($n) => '₹'.number_format($n / 100000, 1).' L';
$initials = fn ($name) => collect(explode(' ', $name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
// A trend line as an SVG path (100 x 32 box).
$spark = function (array $pts) {
    $min = min($pts);
    $max = max($pts);
    $span = max(1, $max - $min);
    $n = count($pts) - 1;

    return collect($pts)->map(fn ($v, $i) => ($i ? 'L' : 'M').round($i / $n * 100, 1).' '.round(30 - ($v - $min) / $span * 26, 1))->implode(' ');
};
$srcTotal = max(1, collect($sources)->sum('value'));
$at = 0;
$ring = collect($sources)->map(function ($s) use (&$at, $srcTotal) {
    $from = $at;
    $at += $s['value'] / $srcTotal * 100;

    return $s['color'].' '.round($from, 2).'% '.round($at, 2).'%';
})->implode(',');
$funnelMax = max(1, $funnel[0]['count']);
$props['before'] = Str::of(auth()->user()->full_name)->before(' ');
$props['full_name'] = auth()->user()->full_name;
$props['kpisRows'] = [];
foreach ($kpis as $k) {
    $item1 = [];
    $item1['tone'] = $k['tone'];
    $item1['icon'] = $k['icon'];
    $item1['value'] = $k['value'];
    $item1['label'] = $k['label'];
    $item1['classes'] = Arr::toCssClasses(['kpi-trend', 'down' => $k['trend'] < 0]);
    $item1['trend'] = $k['trend'] < 0 ? '▼' : '▲';
    $item1['trend2'] = abs($k['trend']);
    $item1['hint'] = $k['hint'];
    $item1['spark'] = $spark($k['spark']);
    $item1['tone2'] = $k['tone'];
    $item1['spark2'] = $spark($k['spark']);
    $item1['tone3'] = $k['tone'];
    $props['kpisRows'][] = $item1;
}
$props['funnelRows'] = [];
foreach ($funnel as $f) {
    $item1 = [];
    $item1['label2'] = $f['label'];
    $item1['color'] = $f['color'];
    $item1['funnelMax'] = max(12, round($f['count'] / $funnelMax * 100));
    $item1['count'] = $f['count'];
    $item1['amount'] = $f['amount'] ? $inr($f['amount']) : '—';
    $props['funnelRows'][] = $item1;
}
$props['funnelMax'] = round(end($funnel)['count'] / $funnelMax * 100);
$props['ring'] = $ring;
$props['value'] = collect($sources)->sum('value');
$props['sourcesRows'] = [];
foreach ($sources as $s) {
    $item1 = [];
    $item1['color2'] = $s['color'];
    $item1['label3'] = $s['label'];
    $item1['srcTotal'] = round($s['value'] / $srcTotal * 100);
    $props['sourcesRows'][] = $item1;
}
$props['leadsRows'] = [];
foreach ($leads as $i => $l) {
    $item1 = [];
    $pal = [['#5B4BDB', '#8b7cf6'], ['#1d6fc4', '#4fa3f7'], ['#0b7a4b', '#34c38f'], ['#b0267a', '#f06292'], ['#c27c0e', '#f5b041']][$i % 5];
    $item1['pal'] = $pal[0];
    $item1['pal2'] = $pal[1];
    $item1['name'] = $initials($l['name']);
    $item1['name2'] = $l['name'];
    $item1['company'] = $l['company'];
    $item1['source'] = $l['source'];
    $item1['status'] = strtolower($l['status']);
    $item1['status2'] = $l['status'];
    $item1['score'] = $l['score'];
    $item1['score2'] = $l['score'] >= 75 ? '#0b7a4b' : ($l['score'] >= 55 ? '#f0a23b' : '#d94b4b');
    $item1['score3'] = $l['score'];
    $item1['added'] = $l['added'];
    $props['leadsRows'][] = $item1;
}
$props['dealsRows'] = [];
foreach ($deals as $d) {
    $item1 = [];
    $item1['name3'] = $d['name'];
    $item1['amount2'] = $inr($d['amount']);
    $item1['company2'] = $d['company'];
    $item1['stage'] = $d['stage'];
    $item1['close'] = $d['close'];
    $item1['chance'] = $d['chance'];
    $item1['chance2'] = $d['chance'];
    $props['dealsRows'][] = $item1;
}
$props['meetings'] = $activity['meetings'];
$props['calls'] = $activity['calls'];
$props['tasks'] = $activity['tasks'];
$props['agendaRows'] = [];
foreach ($agenda as $a) {
    $item1 = [];
    $item1['color3'] = $a['color'];
    $item1['time'] = $a['time'];
    $item1['kind'] = $a['kind'];
    $item1['title'] = $a['title'];
    $item1['note'] = $a['note'];
    $props['agendaRows'][] = $item1;
}
$props['campaignsRows'] = [];
foreach ($campaigns as $c) {
    $item1 = [];
    $open = round($c['opened'] / $c['sent'] * 100);
    $item1['color4'] = $c['color'];
    $item1['open'] = $open;
    $item1['open2'] = $open;
    $item1['open3'] = $open;
    $item1['name4'] = $c['name'];
    $item1['channel'] = $c['channel'];
    $item1['sent'] = number_format($c['sent']);
    $item1['replies'] = $c['replies'];
    $item1['sent2'] = round($c['replies'] / $c['sent'] * 100);
    $props['campaignsRows'][] = $item1;
}
