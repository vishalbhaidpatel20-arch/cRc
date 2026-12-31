<?php

use App\Models\CrmActivity;
use App\Support\UserTime;

$props['title'] = $item->title;
$local = fn ($utc, $format = 'd M Y, H:i') => $utc ? UserTime::local($utc, $tz)->format($format) : null;
$label = ucfirst($slug);
$state = $item->isOverdue() ? 'overdue' : $item->status;
$list = fn (array $q = []) => route('crm.'.$slug.'.index', $q);
// What it is about, most specific first, as [type, name, url].
$about = collect([
    $item->deal ? ['Deal', $item->deal->name, route('crm.deals.show', $item->deal)] : null,
    $item->contact ? ['Contact', $item->contact->name, route('crm.contacts.show', $item->contact)] : null,
    $item->account ? ['Account', $item->account->name, route('crm.accounts.show', $item->account)] : null,
    $item->lead ? ['Lead', $item->lead->name, route('crm.leads.show', $item->lead)] : null,
])->filter()->values();
$reminder = $item->remind_minutes === null ? 'None' : (CrmActivity::REMINDERS[$item->remind_minutes] ?? $item->remind_minutes.' minutes before');
$props['cards'] = self::data('crm.activities._cards', (['current' => $state]) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['list'] = $list();
$props['previousActivityUrl'] = $adjacentActivities[0] ? route('crm.activities.show', $adjacentActivities[0]) : null;
$props['nextActivityUrl'] = $adjacentActivities[1] ? route('crm.activities.show', $adjacentActivities[1]) : null;
$props['label'] = $label;
$props['canItem'] = (bool) (auth()->user()->can('update', $item));
if ($props['canItem']) {
    $props['crmActivitiesShowUrl'] = route('crm.activities.show', $item);
    $props['crm_activity_id'] = $item->crm_activity_id;
    $props['crmActivitiesShowUrl2'] = route('crm.activities.show', $item);
    $props['crm_activity_id2'] = $item->crm_activity_id;
}
$props['avatar'] = self::data('crm._avatar', (['name' => $item->title, 'tone' => ['open' => 'blue', 'overdue' => 'red', 'done' => 'green', 'cancelled' => 'grey'][$state]]) + get_defined_vars());
$props['title'] = $item->title;
$props['kind'] = ucfirst($item->kind);
$props['state'] = $state;
$props['state2'] = CrmActivity::label($state);
$props['showOutcome'] = (bool) ($item->outcome);
if ($props['showOutcome']) {
    $props['outcome'] = CrmActivity::label($item->outcome);
}
$props['state3'] = CrmActivity::label($state);
$props['showState'] = (bool) ($state === 'overdue');
if ($props['showState']) {
    $props['due_at'] = $local($item->due_at);
} else {
    $props['due_at2'] = $local($item->due_at);
}
$props['showIsNotEmpty'] = (bool) ($about->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['about'] = $about[0][2];
    $props['about2'] = $about[0][1];
} else {
}
$props['tabs'] = self::data('crm._tabs', (['name' => 'activity-tab', 'tabs' => ['overview' => 'Overview', 'other' => 'Linked records & history']]) + get_defined_vars());
$props['kind2'] = ucfirst($item->kind);
$props['full_name'] = $item->user?->full_name;
$props['due_at3'] = $local($item->due_at);
$props['reminder'] = $reminder;
$props['showKind'] = (bool) ($item->kind !== 'task');
if ($props['showKind']) {
    $props['duration_minutes'] = $item->duration_minutes ? $item->duration_minutes.' minutes' : '—';
}
$props['showKind2'] = (bool) ($item->kind === 'call');
if ($props['showKind2']) {
    $props['outcome2'] = $item->outcome ? CrmActivity::label($item->outcome) : '—';
}
$props['showBody'] = (bool) ($item->body);
if ($props['showBody']) {
    $props['body'] = $item->body;
} else {
}
$props['canItem2'] = (bool) (auth()->user()->can('update', $item));
if ($props['canItem2']) {
    $props['crm_activity_id3'] = $item->crm_activity_id;
}
$props['formattedDate'] = $item->created_at?->format('d M Y, H:i');
$createdAt = UserTime::local($item->created_at, $tz);
$props['timelineRows'] = [[
    'id' => 'created-'.$item->crm_activity_id,
    'dateLabel' => $createdAt->format('d/m/Y'),
    'timeLabel' => $createdAt->format('h:i A'),
    'sortKey' => $createdAt->getTimestamp(),
    'kind' => ucfirst($item->kind),
    'title' => ucfirst($item->kind).' planned',
    'body' => $item->body,
    'owner' => $item->user?->full_name,
    'status' => CrmActivity::label($item->status),
]];
if (! $item->isOpen() && $item->occurred_at) {
    $finishedAt = UserTime::local($item->occurred_at, $tz);
    $props['timelineRows'][] = ['id' => 'finished-'.$item->crm_activity_id, 'dateLabel' => $finishedAt->format('d/m/Y'),
        'timeLabel' => $finishedAt->format('h:i A'), 'sortKey' => $finishedAt->getTimestamp(), 'kind' => ucfirst($item->kind),
        'title' => 'Marked '.$item->status, 'owner' => $item->user?->full_name];
}
if ($item->reminded_at) {
    $remindedAt = UserTime::local($item->reminded_at, $tz);
    $props['timelineRows'][] = ['id' => 'reminder-'.$item->crm_activity_id, 'dateLabel' => $remindedAt->format('d/m/Y'),
        'timeLabel' => $remindedAt->format('h:i A'), 'sortKey' => $remindedAt->getTimestamp(), 'kind' => 'Reminder', 'title' => 'Reminder sent'];
}
$props['status'] = $item->status === 'cancelled' ? 'Cancelled at' : 'Done at';
$props['isOpen'] = $item->isOpen() ? '—' : $local($item->occurred_at);
$props['reminded_at'] = $item->reminded_at ? $local($item->reminded_at) : 'Not yet';
$props['isOpen2'] = $item->isOpen() ? 'Yes, while open' : 'No: finished items are final';
$props['aboutRows'] = [];
foreach ($about as [$type, $name, $url]) {
    $item1 = [];
    $item1['type'] = $type;
    $item1['url'] = $url;
    $item1['name'] = $name;
    $props['aboutRows'][] = $item1;
}
$props['crmCalendarIndexUrl'] = route('crm.calendar.index', ['day' => UserTime::local($item->due_at, $tz)->format('Y-m-d')]);
$props['canItem3'] = (bool) (auth()->user()->can('update', $item));
if ($props['canItem3']) {
    $props['modal'] = self::data('components.modal', (['id' => 'plan-edit-'.$item->crm_activity_id, 'marker' => 'event-edit-'.$item->crm_activity_id, 'title' => 'Edit '.$kind, 'action' => route('crm.activities.update', $item), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['planFields'] = self::data('crm.activities._plan-fields', (['scope' => 'event-edit-'.$item->crm_activity_id]) + get_defined_vars());
    $props['finish'] = self::data('crm.activities._finish', get_defined_vars());
}
