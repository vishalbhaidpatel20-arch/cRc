<?php

$props['canRecord'] = (bool) (auth()->user()->can('toggle', $record));
if ($props['canRecord']) {
    $props['record'] = route($route, $record);
    $props['csrf_token'] = csrf_token();
    $props['is_active'] = $record->is_active ? 'Deactivate' : 'Activate';
}
