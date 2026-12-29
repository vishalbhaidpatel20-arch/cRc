<?php

use App\Models\CrmActivity;
use App\Support\UserTime;

$active = ! isset($scope) || old('_modal') === $scope;
$v = fn ($key, $default = null) => $active ? old($key, $item->{$key} ?? $default) : ($item->{$key} ?? $default);
$err = fn ($key) => $active ? $errors->first($key) : '';
$due = $active && old('due_at') ? old('due_at') : ($item->due_at ? UserTime::local($item->due_at, $tz)->format('Y-m-d\TH:i') : ($defaultDue ?? ''));
$links = [
    'crm_lead_id' => ['Lead', $pickLeads, 'crm_lead_id'],
    'crm_account_id' => ['Account', $pickAccounts, 'crm_account_id'],
    'crm_contact_id' => ['Contact', $pickContacts, 'crm_contact_id'],
    'crm_deal_id' => ['Deal', $pickDeals, 'crm_deal_id'],
];
$props['showAskKind'] = (bool) (! empty($askKind));
if ($props['showAskKind']) {
    $props['plannedKinds'] = [];
    foreach (CrmActivity::PLANNED_KINDS as $k) {
        $item1 = [];
        $item1['k'] = $k;
        $item1['selected'] = (bool) ($v('kind', 'task') === $k);
        $item1['k2'] = ucfirst($k);
        $props['plannedKinds'][] = $item1;
    }
    $props['showKind'] = (bool) ($err('kind'));
    if ($props['showKind']) {
        $props['kind'] = $err('kind');
    }
}
$props['title'] = $v('title');
$props['showTitle'] = (bool) ($err('title'));
if ($props['showTitle']) {
    $props['title2'] = $err('title');
}
$props['due'] = $due;
$props['showDueAt'] = (bool) ($err('due_at'));
if ($props['showDueAt']) {
    $props['due_at'] = $err('due_at');
}
$props['duration_minutes'] = $v('duration_minutes');
$props['showDurationMinutes'] = (bool) ($err('duration_minutes'));
if ($props['showDurationMinutes']) {
    $props['duration_minutes2'] = $err('duration_minutes');
}
$props['reminders'] = [];
foreach (CrmActivity::REMINDERS as $m => $label) {
    $item1 = [];
    $item1['m'] = $m;
    $item1['selected2'] = (bool) ((string) $v('remind_minutes') === (string) $m);
    $item1['label'] = $label;
    $props['reminders'][] = $item1;
}
$props['showRemindMinutes'] = (bool) ($err('remind_minutes'));
if ($props['showRemindMinutes']) {
    $props['remind_minutes'] = $err('remind_minutes');
}
$props['body'] = $v('body');
$props['showBody'] = (bool) ($err('body'));
if ($props['showBody']) {
    $props['body2'] = $err('body');
}
$props['linksRows'] = [];
foreach ($links as $field => [$label, $options, $key]) {
    $item1 = [];
    $item1['label2'] = $label;
    $item1['field'] = $field;
    $item1['optionsRows'] = [];
    foreach ($options as $o) {
        $item2 = [];
        $item2['key'] = $o->{$key};
        $item2['selected'] = (bool) ((string) $v($field) === (string) $o->{$key});
        $item2['name'] = $o->name;
        $item1['optionsRows'][] = $item2;
    }
    $item1['showField'] = (bool) ($err($field));
    if ($item1['showField']) {
        $item1['field2'] = $err($field);
    }
    $props['linksRows'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($formOwners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['formOwnersRows'] = [];
    foreach ($formOwners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected3'] = (bool) ((int) $v('user_id', auth()->id()) === $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['formOwnersRows'][] = $item1;
    }
    $props['showUserId'] = (bool) ($err('user_id'));
    if ($props['showUserId']) {
        $props['user_id'] = $err('user_id');
    }
}
$props['full'] = url()->full();
