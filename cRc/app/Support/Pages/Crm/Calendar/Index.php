<?php

use App\Models\CrmActivity;
use App\Support\UserTime;
use Illuminate\Support\Arr;

$props['title'] = 'CRM calendar';
$sk = $selected->format('Y-m-d');
$ym = $month->format('Y-m');
$dayItems = $items[$sk] ?? collect();
$query = fn (array $extra) => array_filter($extra + ['user_id' => $whose !== auth()->id() ? $whose : null]);
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['crmTasksIndexUrl'] = route('crm.tasks.index');
$props['crmMeetingsIndexUrl'] = route('crm.meetings.index');
$props['crmCallsIndexUrl'] = route('crm.calls.index');
$props['crmCalendarIndexUrl'] = route('crm.calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]);
$props['formattedDate'] = $month->format('F Y');
$props['crmCalendarIndexUrl2'] = route('crm.calendar.index', $query(['month' => $month->subMonth()->format('Y-m')]));
$props['crmCalendarIndexUrl3'] = route('crm.calendar.index', $query([]));
$props['crmCalendarIndexUrl4'] = route('crm.calendar.index', $query(['month' => $month->addMonth()->format('Y-m')]));
$props['showIsNotEmpty'] = (bool) ($formOwners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ym'] = $ym;
    $props['formOwnersRows'] = [];
    foreach ($formOwners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected'] = (bool) ($whose === $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['formOwnersRows'][] = $item1;
    }
}
$props['sunRows'] = [];
foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow) {
    $item1 = [];
    $item1['dow'] = $dow;
    $props['sunRows'][] = $item1;
}
$props['days'] = [];
for ($d = $gridStart; $d->lte($gridEnd); $d = $d->addDay()) {
    $item1 = [];
    $key = $d->format('Y-m-d');
    $list = $items[$key] ?? collect();
    $dayPlans = $plans[$key] ?? collect();
    $item1['crmCalendarIndexUrl'] = route('crm.calendar.index', $query(['month' => $ym, 'day' => $key]));
    $item1['classes'] = Arr::toCssClasses(['cal-day', 'out' => ! $d->isSameMonth($month), 'today' => $d->equalTo($today), 'selected' => $key === $sk]);
    $item1['day'] = $d->day;
    $item1['takeRows'] = [];
    foreach ($list->take(3) as $a) {
        $item2 = [];
        $item2['status'] = $a->status === 'done' ? 'done' : ($a->isOverdue() ? 'overdue' : 'plan');
        $item2['kind'] = ucfirst($a->kind);
        $item2['title'] = $a->title;
        $item1['takeRows'][] = $item2;
    }
    $item1['countRows'] = [];
    foreach ($dayPlans->take(max(0, 3 - $list->count())) as $e) {
        $item2 = [];
        $item2['formattedDate'] = $e->all_day ? '' : UserTime::local($e->start_at, $tz)->format('H:i').' ';
        $item2['title2'] = $e->title;
        $item1['countRows'][] = $item2;
    }
    $item1['showCount'] = (bool) ($list->count() + $dayPlans->count() > 3);
    if ($item1['showCount']) {
        $item1['count'] = $list->count() + $dayPlans->count() - 3;
    }
    $props['days'][] = $item1;
}
$props['formattedDate2'] = $selected->format('l, d M Y');
$props['dayItemsRows'] = [];
foreach ($dayItems as $a) {
    $item1 = [];
    $item1['formattedDate'] = UserTime::local($a->due_at, $tz)->format('H:i');
    $item1['status'] = $a->status === 'done' ? 'done' : '';
    $item1['isOverdue'] = $a->isOverdue() ? 'overdue' : 'plan';
    $item1['kind'] = $a->kind;
    $item1['crmActivitiesShowUrl'] = route('crm.activities.show', $a);
    $item1['title'] = $a->title;
    $item1['relatedName'] = $a->relatedName();
    $item1['showDurationMinutes'] = (bool) ($a->duration_minutes);
    if ($item1['showDurationMinutes']) {
        $item1['duration_minutes'] = $a->duration_minutes;
    }
    $item1['canA'] = (bool) (auth()->user()->can('update', $a));
    if ($item1['canA']) {
        $item1['crm_activity_id'] = $a->crm_activity_id;
    }
    $item1['canA2'] = (bool) (auth()->user()->can('update', $a));
    if ($item1['canA2']) {
        $item1['finish'] = self::data('crm.activities._finish', (['item' => $a]) + get_defined_vars());
    }
    $props['dayItemsRows'][] = $item1;
}
if (! $props['dayItemsRows']) {
    $props['showSk'] = (bool) (($plans[$sk] ?? collect())->isEmpty());
}
$props['skRows'] = [];
foreach (($plans[$sk] ?? collect()) as $e) {
    $item1 = [];
    $item1['formattedDate2'] = $e->all_day ? 'All day' : UserTime::local($e->start_at, $tz)->format('H:i');
    $item1['isDone'] = $e->isDone() ? 'done' : '';
    $item1['title2'] = $e->title;
    $item1['showNotes'] = (bool) ($e->notes);
    if ($item1['showNotes']) {
        $item1['notes'] = $e->notes;
    }
    $item1['calendarIndexUrl'] = route('calendar.index', ['month' => $ym, 'day' => $sk]);
    $props['skRows'][] = $item1;
}
$props['modal'] = self::data('components.modal', (['id' => 'crm-plan-modal', 'marker' => 'event-new', 'title' => 'Plan something', 'action' => route('crm.calendar.store'), 'submit' => 'Plan it', 'open' => request()->boolean('new')]));
$props['planFields'] = self::data('crm.activities._plan-fields', (['item' => new CrmActivity(['kind' => 'task']), 'askKind' => true, 'scope' => 'event-new', 'defaultDue' => $sk.'T09:00']) + get_defined_vars());
