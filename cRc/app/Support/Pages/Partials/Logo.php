<?php

$decorative = $decorative ?? false;
$props['class'] = $class ?? 'logo';
$props['decorative'] = $decorative ? 'true' : null;
$props['decorative2'] = $decorative ? null : 'img';
$props['decorative3'] = $decorative ? null : 'cRc, Customer Relationship Console';
$props['showDecorative'] = (bool) (! ($decorative));
