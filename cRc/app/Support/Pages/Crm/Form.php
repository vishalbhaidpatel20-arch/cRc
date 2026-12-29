<?php

$active = ! isset($scope) || old('_modal') === $scope;
$current = function (array $f) use ($record) {
    $v = array_key_exists('value', $f) ? $f['value'] : $record->{$f['name']};
    if ($v instanceof DateTimeInterface) {
        $v = $v->format(($f['type'] ?? '') === 'datetime-local' ? 'Y-m-d\TH:i' : 'Y-m-d');
    }

    return $v;
};
$val = fn (array $f) => $active ? old($f['name'], $current($f)) : $current($f);
$err = fn (string $name) => $active ? $errors->first($name) : '';
$owners = $formOwners ?? collect();
$props['fieldsRows'] = [];
foreach ($fields as $f) {
    $item1 = [];
    $type = $f['type'] ?? 'text';
    $value = $val($f);
    $item1['label'] = $f['label'];
    $item1['required'] = ! empty($f['required']) ? ' *' : '';
    $item1['showType'] = (bool) ($type === 'select');
    if ($item1['showType']) {
        $item1['name'] = $f['name'];
        $item1['required2'] = (bool) (! empty($f['required']));
        $item1['showEmpty'] = (bool) (isset($f['empty']));
        if ($item1['showEmpty']) {
            $item1['empty'] = $f['empty'];
        }
        $item1['optionsRows'] = [];
        foreach ($f['options'] as $optValue => $optLabel) {
            $item2 = [];
            $item2['optValue'] = $optValue;
            $item2['selected'] = (bool) ((string) $value === (string) $optValue);
            $item2['optLabel'] = $optLabel;
            $item1['optionsRows'][] = $item2;
        }
    } else {
        $item1['showType2'] = (bool) ($type === 'textarea');
        if ($item1['showType2']) {
            $item1['name2'] = $f['name'];
            $item1['rows'] = $f['rows'] ?? 3;
            $item1['max'] = (isset($f['max'])) ? ($f['max']) : null;
            $item1['required3'] = (bool) (! empty($f['required']));
            $item1['value'] = $value;
        } else {
            $item1['name3'] = $f['name'];
            $item1['type'] = $type;
            $item1['value2'] = $value ?? '';
            $item1['max2'] = (isset($f['max'])) ? ($f['max']) : null;
            $item1['min'] = (isset($f['min'])) ? ($f['min']) : null;
            $item1['max_value'] = (isset($f['max_value'])) ? ($f['max_value']) : null;
            $item1['step'] = (isset($f['step'])) ? ($f['step']) : null;
            $item1['type2'] = $type === 'number' ? 'decimal' : ($type === 'tel' ? 'tel' : null);
            $item1['required4'] = (bool) (! empty($f['required']));
        }
    }
    $item1['showName'] = (bool) ($err($f['name']));
    if ($item1['showName']) {
        $item1['name4'] = $err($f['name']);
    }
    $props['fieldsRows'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected'] = (bool) ((int) ($active ? old('owner_id', $record->owner_id) : $record->owner_id) === $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
    $props['showOwnerId'] = (bool) ($err('owner_id'));
    if ($props['showOwnerId']) {
        $props['owner_id'] = $err('owner_id');
    }
}
