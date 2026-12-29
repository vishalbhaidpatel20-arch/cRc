<?php

use App\Models\CrmActivity;
use App\Support\UserTime;

$props['activitiesRows'] = [];
foreach ($activities as $a) {
    $item1 = [];
    $item1['formattedDate'] = UserTime::local($a->occurred_at ?? $a->due_at, UserTime::zone(request()))->format('d M Y, H:i');
    $item1['kind'] = ucfirst($a->kind);
    $item1['title'] = $a->title ? $a->title.($a->body ? ': ' : '') : '';
    $item1['body'] = $a->body;
    $item1['isOverdue'] = $a->isOverdue() ? 'overdue' : $a->status;
    $item1['isOverdue2'] = $a->isOverdue() ? 'Overdue' : CrmActivity::label($a->status);
    $item1['showOutcome'] = (bool) ($a->outcome);
    if ($item1['showOutcome']) {
        $item1['outcome'] = CrmActivity::label($a->outcome);
    }
    $item1['full_name'] = $a->user?->full_name;
    $props['activitiesRows'][] = $item1;
}
