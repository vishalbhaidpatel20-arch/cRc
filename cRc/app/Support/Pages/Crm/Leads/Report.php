<?php

use App\Models\CrmLead;

$props['title'] = 'Owner report';
$props['isAdmin'] = auth()->user()->isAdmin() ? '' : ' You see your own numbers only.';
$props['statuses'] = [];
foreach (CrmLead::STATUSES as $st) {
    $item1 = [];
    $item1['st'] = CrmLead::statusLabel($st);
    $props['statuses'][] = $item1;
}
$props['detailRows'] = [];
foreach ($rows as $r) {
    $item1 = [];
    $item1['owner_name'] = $r->owner_name;
    $item1['total'] = $r->total;
    $item1['statuses'] = [];
    foreach (CrmLead::STATUSES as $st) {
        $item2 = [];
        $item2['st'] = $r->{$st};
        $item1['statuses'][] = $item2;
    }
    $item1['activities'] = $r->activities;
    $props['detailRows'][] = $item1;
}
if (! $props['detailRows']) {
    $props['statuses'] = 3 + count(CrmLead::STATUSES);
}
