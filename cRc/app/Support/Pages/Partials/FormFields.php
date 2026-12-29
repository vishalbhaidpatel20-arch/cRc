<?php

use App\Support\ModuleForm;

$props['dataRows'] = [];
foreach (ModuleForm::fields($module, $model, $data ?? []) as $f) {
    $item1 = [];
    $errorKey = $f['error'] ?? $f['name'];
    $item1['showType'] = (bool) ($f['type'] === 'select');
    if ($item1['showType']) {
        $item1['label'] = $f['label'];
        $item1['required'] = ($f['required'] ?? false) ? ' *' : '';
        $item1['name'] = $f['name'];
        $item1['required2'] = (bool) ($f['required'] ?? false);
        $item1['showEmpty'] = (bool) (isset($f['empty']));
        if ($item1['showEmpty']) {
            $item1['empty'] = $f['empty'];
        }
        $item1['optionsRows'] = [];
        foreach ($f['options'] as $optValue => $optLabel) {
            $item2 = [];
            $item2['optValue'] = $optValue;
            $item2['selected'] = (bool) ((string) old($f['name'], $f['value']) === (string) $optValue);
            $item2['optLabel'] = $optLabel;
            $item1['optionsRows'][] = $item2;
        }
        $item1['errorErrorKey'] = (bool) ($errors->has($errorKey));
        if ($item1['errorErrorKey']) {
            $message = $errors->first($errorKey);
            $item1['message'] = $message;
        }
    } else {
        $item1['showType2'] = (bool) ($f['type'] === 'file');
        if ($item1['showType2']) {
            $item1['label2'] = $f['label'];
            $item1['showValue'] = (bool) ($f['value']);
            if ($item1['showValue']) {
                $item1['value'] = $f['value'];
            }
            $item1['name2'] = $f['name'];
            $item1['errorErrorKey2'] = (bool) ($errors->has($errorKey));
            if ($item1['errorErrorKey2']) {
                $message = $errors->first($errorKey);
                $item1['message2'] = $message;
            }
        } else {
            $item1['showType3'] = (bool) ($f['type'] === 'checkboxes');
            if ($item1['showType3']) {
                $chosen = old($f['name'], $f['value']);
                $item1['label3'] = $f['label'];
                $item1['optionsRows2'] = [];
                foreach ($f['options'] as $optValue => $optLabel) {
                    $item2 = [];
                    $item2['name'] = $f['name'];
                    $item2['optValue2'] = $optValue;
                    $item2['checked'] = (bool) (in_array($optValue, $chosen));
                    $item2['optLabel2'] = $optLabel;
                    $item1['optionsRows2'][] = $item2;
                }
                if (! $item1['optionsRows2']) {
                    $item1['none'] = $f['none'] ?? '';
                }
                $item1['errorErrorKey3'] = (bool) ($errors->has($errorKey));
                if ($item1['errorErrorKey3']) {
                    $message = $errors->first($errorKey);
                    $item1['message3'] = $message;
                }
            } else {
                $item1['showType4'] = (bool) ($f['type'] === 'checkbox');
                if ($item1['showType4']) {
                    $item1['name3'] = $f['name'];
                    $item1['checked'] = (bool) (old($f['name'], $f['value']));
                    $item1['label4'] = $f['label'];
                } else {
                    $item1['textField'] = self::data('partials._text-field', (['name' => $f['name'], 'label' => $f['label'], 'value' => $f['value'], 'type' => $f['type'], 'required' => $f['required'] ?? false, 'maxlength' => $f['maxlength'] ?? null, 'placeholder' => $f['placeholder'] ?? null]) + get_defined_vars());
                }
            }
        }
    }
    $props['dataRows'][] = $item1;
}
