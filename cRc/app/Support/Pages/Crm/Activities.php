<?php

use App\Models\CrmActivity;
use App\Support\UserTime;

$props['activitiesRows'] = [];
foreach ($activities as $a) {
    $item1 = [];
    $at = UserTime::local($a->occurred_at ?? $a->due_at, UserTime::zone(request()));
    $item1['id'] = $a->crm_activity_id;
    $item1['formattedDate'] = $at->format('d M Y, H:i');
    $item1['dateLabel'] = $at->format('d/m/Y');
    $item1['timeLabel'] = $at->format('h:i A');
    $item1['sortKey'] = $at->getTimestamp();
    $item1['kind'] = ucfirst($a->kind);
    $item1['title'] = $a->title ? $a->title.($a->body ? ': ' : '') : '';
    $item1['body'] = $a->body;
    $item1['isOverdue'] = $a->isOverdue() ? 'overdue' : $a->status;
    $item1['isOverdue2'] = $a->isOverdue() ? 'Overdue' : CrmActivity::label($a->status);
    $item1['status'] = $item1['isOverdue2'];
    $item1['showOutcome'] = (bool) ($a->outcome);
    if ($item1['showOutcome']) {
        $item1['outcome'] = CrmActivity::label($a->outcome);
    }
    $item1['full_name'] = $a->user?->full_name;
    $item1['owner'] = $a->user?->full_name;
    $props['activitiesRows'][] = $item1;
}
