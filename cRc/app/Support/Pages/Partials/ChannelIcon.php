<?php

$props['showChannel'] = (bool) ($channel === 'call');
if ($props['showChannel']) {
} else {
    $props['showChannel2'] = (bool) ($channel === 'whatsapp');
    if ($props['showChannel2']) {
    } else {
        $props['showChannel3'] = (bool) ($channel === 'email');
        if ($props['showChannel3']) {
        } else {
        }
    }
}
