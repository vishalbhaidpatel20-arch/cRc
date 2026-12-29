<?php

use App\Models\MessageTemplate;

$active = ! isset($scope) || old('_modal') === $scope;
$val = fn ($key) => $active ? old($key, $template->{$key}) : $template->{$key};
$err = fn ($key) => $active ? $errors->first($key) : '';
$props['name'] = $val('name');
$props['showName'] = (bool) ($err('name'));
if ($props['showName']) {
    $props['name2'] = $err('name');
}
$props['channels'] = [];
foreach (MessageTemplate::CHANNELS as $ch) {
    $item1 = [];
    $item1['ch'] = $ch;
    $item1['selected'] = (bool) ($val('channel') === $ch);
    $item1['ch2'] = $ch;
    $props['channels'][] = $item1;
}
$props['showChannel'] = (bool) ($err('channel'));
if ($props['showChannel']) {
    $props['channel'] = $err('channel');
}
$props['categories'] = [];
foreach (MessageTemplate::CATEGORIES as $c) {
    $item1 = [];
    $item1['c'] = $c;
    $item1['selected2'] = (bool) ($val('category') === $c);
    $item1['c2'] = str_replace('_', ' ', $c);
    $props['categories'][] = $item1;
}
$props['subject'] = $val('subject');
$props['showSubject'] = (bool) ($err('subject'));
if ($props['showSubject']) {
    $props['subject2'] = $err('subject');
}
$props['body'] = $val('body');
$props['showBody'] = (bool) ($err('body'));
if ($props['showBody']) {
    $props['body2'] = $err('body');
}
