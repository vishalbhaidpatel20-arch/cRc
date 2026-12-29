<?php

foreach (['tone' => 'brand', 'icon' => 'ticket', 'label', 'value', 'hint' => null, 'href' => null, 'active' => false] as $name => $default) {
    if (is_string($name) && ! array_key_exists($name, $input)) {
        ${$name} = $default;
    }
}
$tag = $href ? 'a' : 'div';
$props['tag'] = $tag;
$props['tone'] = $tone;
$props['active'] = $active ? ' dstat-active' : '';
$props['href'] = ($href) ? ($href) : null;
$props['active2'] = ($active) ? ('true') : null;
$props['icon'] = $icon;
$props['value'] = $value;
$props['label'] = $label;
$props['showHint'] = (bool) ($hint);
if ($props['showHint']) {
    $props['hint'] = $hint;
}
