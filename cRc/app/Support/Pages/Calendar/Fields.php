<?php

use App\Models\CalendarEvent;
use App\Support\UserTime;

$active = ! isset($scope) || old('_modal') === $scope;
$failed = $active && old('_modal') !== null;
$local = $event->exists ? UserTime::local($event->start_at, $tz) : null;
$val = fn ($key, $default) => $failed ? old($key, $default) : $default;
$err = fn ($key) => $active ? $errors->first($key) : '';
$allDay = $failed ? (bool) old('all_day') : (bool) $event->all_day;
$module = $failed ? old('module', 'support') : ($event->exists ? $event->module : 'support');
$remind = $failed ? old('remind_minutes') : ($event->exists ? $event->remind_minutes : 15);
$props['tz'] = $tz;
$props['title'] = $val('title', $event->title);
$props['showTitle'] = (bool) ($err('title'));
if ($props['showTitle']) {
    $props['title2'] = $err('title');
}
$props['modules'] = [];
foreach (CalendarEvent::MODULES as $key => $label) {
    $item1 = [];
    $item1['key'] = $key;
    $item1['selected'] = (bool) ($module === $key);
    $item1['label'] = $label;
    $props['modules'][] = $item1;
}
$props['showModule'] = (bool) ($err('module'));
if ($props['showModule']) {
    $props['module'] = $err('module');
}
$props['formattedDate'] = $val('date', $local?->format('Y-m-d') ?? $day);
$props['showDate'] = (bool) ($err('date'));
if ($props['showDate']) {
    $props['date'] = $err('date');
}
$props['formattedDate2'] = $val('time', ($event->exists && ! $event->all_day) ? $local->format('H:i') : '09:00');
$props['showTime'] = (bool) ($err('time'));
if ($props['showTime']) {
    $props['time'] = $err('time');
}
$props['checked'] = (bool) ($allDay);
$props['selected'] = (bool) ($remind === null || $remind === '');
$props['remindersRows'] = [];
foreach ($reminders as $m) {
    $item1 = [];
    $item1['m'] = $m;
    $item1['selected2'] = (bool) ($remind !== null && $remind !== '' && (int) $remind === $m);
    $item1['m2'] = CalendarEvent::reminderLabel($m);
    $props['remindersRows'][] = $item1;
}
$props['showRemindMinutes'] = (bool) ($err('remind_minutes'));
if ($props['showRemindMinutes']) {
    $props['remind_minutes'] = $err('remind_minutes');
}
$props['notes'] = $val('notes', $event->notes);
$props['showNotes'] = (bool) ($err('notes'));
if ($props['showNotes']) {
    $props['notes2'] = $err('notes');
}
