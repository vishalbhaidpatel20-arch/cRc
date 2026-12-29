<?php

$props['showStatus'] = (bool) (session('status'));
if ($props['showStatus']) {
    $props['status'] = session('status');
}
