<?php

use App\Models\CalendarEvent;
use App\Support\UserTime;

$props['title'] = 'Calendar';
$sk = $selected->format('Y-m-d');
$ym = $month->format('Y-m');
$now = now();
$blank = new CalendarEvent;
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['tz'] = $tz;
$props['calendarIndexUrl'] = route('calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]);
$props['stat'] = self::data('components.stat', (['icon' => 'alert', 'tone' => $overdueTotal > 0 ? 'bad' : 'good', 'value' => $overdueTotal, 'label' => 'Overdue tickets', 'hint' => $overdueTotal > 0 ? 'need attention now' : 'nothing late', 'href' => route('tickets.index', ['overdue' => 1])]));
$props['stat2'] = self::data('components.stat', (['icon' => 'clock', 'tone' => $dueTodayCount > 0 ? 'warn' : 'good', 'value' => $dueTodayCount, 'label' => 'Due later today', 'hint' => 'tickets', 'href' => route('calendar.index', ['month' => $today->format('Y-m'), 'day' => $today->format('Y-m-d')])]));
$props['stat3'] = self::data('components.stat', (['icon' => 'check', 'tone' => 'brand', 'value' => $plansToday, 'label' => 'Your plans today', 'hint' => 'still to do', 'href' => route('calendar.index', ['month' => $today->format('Y-m'), 'day' => $today->format('Y-m-d')])]));
$props['formattedDate'] = $month->format('F Y');
$props['calendarIndexUrl2'] = route('calendar.index', ['month' => $month->subMonth()->format('Y-m')]);
$props['calendarIndexUrl3'] = route('calendar.index');
$props['calendarIndexUrl4'] = route('calendar.index', ['month' => $month->addMonth()->format('Y-m')]);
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
    $dayTickets = $tickets[$key] ?? collect();
    $chips = collect();
    $item1['nowRows'] = [];
    foreach ($dayTickets->filter(fn ($t) => $t->due_at->lt($now)) as $t) {
        $item2 = [];
        $chips->push(['overdue', $t->ticket_no.' '.$t->title]);
        $item1['nowRows'][] = $item2;
    }
    $item1['keyRows'] = [];
    foreach (($events[$key] ?? collect()) as $e) {
        $item2 = [];
        $chips->push([$e->isDone() ? 'done' : 'plan mod-'.$e->module, ($e->all_day ? '' : UserTime::local($e->start_at, $tz)->format('H:i').' ').$e->title]);
        $item1['keyRows'][] = $item2;
    }
    $item1['nowRows2'] = [];
    foreach ($dayTickets->filter(fn ($t) => $t->due_at->gte($now)) as $t) {
        $item2 = [];
        $chips->push(['due', $t->ticket_no.' '.$t->title]);
        $item1['nowRows2'][] = $item2;
    }
    $item1['month'] = $d->isSameMonth($month) ? '' : 'out';
    $item1['today'] = $d->isSameDay($today) ? 'today' : '';
    $item1['key'] = $key === $sk ? 'selected' : '';
    $item1['calendarIndexUrl'] = route('calendar.index', ['month' => $ym, 'day' => $key]);
    $item1['formattedDate'] = $d->format('l, j F Y');
    $item1['day'] = $d->day;
    $item1['takeRows'] = [];
    foreach ($chips->take(3) as [$cls, $text]) {
        $item2 = [];
        $item2['cls'] = $cls;
        $item2['text'] = $text;
        $item1['takeRows'][] = $item2;
    }
    $item1['showCount'] = (bool) ($chips->count() > 3);
    if ($item1['showCount']) {
        $item1['count'] = $chips->count() - 3;
    }
    $props['days'][] = $item1;
}
$props['formattedDate2'] = $selected->isSameDay($today) ? 'Today' : $selected->format('l');
$props['formattedDate3'] = $selected->format('j F');
$props['calendarIndexUrl5'] = route('calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]);
$dayEvents = ($events[$sk] ?? collect())->sortBy([fn ($a, $b) => (int) $b->all_day <=> (int) $a->all_day, fn ($a, $b) => $a->start_at <=> $b->start_at]);
$dayDue = $tickets[$sk] ?? collect();
$props['dayEventsRows'] = [];
foreach ($dayEvents as $e) {
    $item1 = [];
    $local = UserTime::local($e->start_at, $tz);
    $item1['formattedDate2'] = $e->all_day ? 'All day' : $local->format('H:i');
    $item1['isDone'] = $e->isDone() ? 'done' : '';
    $item1['module'] = $e->module;
    $item1['isCrm'] = $e->isCrm() ? 'CRM plan' : 'Plan';
    $item1['title'] = $e->title;
    $item1['showNotes'] = (bool) ($e->notes);
    if ($item1['showNotes']) {
        $item1['notes'] = $e->notes;
    }
    $item1['remind_minutes'] = CalendarEvent::reminderLabel($e->remind_minutes);
    $item1['showRemindMinutes'] = (bool) ($e->reminded_at && $e->remind_minutes !== null && ! $e->isDone());
    $item1['calendarEventsDoneUrl'] = route('calendar.events.done', $e);
    $item1['csrf_token'] = csrf_token();
    $item1['isDone2'] = $e->isDone() ? 'Reopen' : 'Done';
    $item1['event_id'] = $e->event_id;
    $item1['calendarIndexUrl2'] = route('calendar.index', ['month' => $ym, 'day' => $sk]);
    $item1['calendarEventsDestroyUrl'] = route('calendar.events.destroy', $e);
    $item1['csrf_token2'] = csrf_token();
    $props['dayEventsRows'][] = $item1;
}
$props['dayDueRows'] = [];
foreach ($dayDue as $t) {
    $item1 = [];
    $late = $t->due_at->lt($now);
    $item1['formattedDate3'] = $t->due_at->format('H:i');
    $item1['late'] = $late ? 'overdue' : 'due';
    $item1['late2'] = $late ? 'Overdue' : 'Due';
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['title2'] = $t->title;
    $item1['name'] = $t->company->name;
    $item1['priority'] = $t->priority;
    $item1['priority2'] = $t->priority;
    $props['dayDueRows'][] = $item1;
}
$props['showIsEmpty'] = (bool) ($dayEvents->isEmpty() && $dayDue->isEmpty());
$props['dayEventsRows2'] = [];
foreach ($dayEvents as $e) {
    $item1 = [];
    $item1['modal'] = self::data('components.modal', (['id' => 'event-edit-'.$e->event_id, 'marker' => 'event-edit-'.$e->event_id, 'title' => 'Edit plan', 'action' => route('calendar.events.update', $e), 'method' => 'PUT', 'submit' => 'Save changes']));
    $item1['fields'] = self::data('calendar._fields', (['event' => $e, 'tz' => $tz, 'day' => $sk, 'reminders' => $reminders, 'scope' => 'event-edit-'.$e->event_id]) + get_defined_vars());
    $props['dayEventsRows2'][] = $item1;
}
$props['showOverdueTotal'] = (bool) ($overdueTotal > 0);
if ($props['showOverdueTotal']) {
    $props['overdueTotal'] = $overdueTotal;
}
$props['overdueRows'] = [];
foreach ($overdue as $t) {
    $item1 = [];
    $item1['ticketsShowUrl2'] = route('tickets.show', $t);
    $item1['ticket_no2'] = $t->ticket_no;
    $item1['title3'] = $t->title;
    $item1['name2'] = $t->company->name;
    $item1['true'] = $t->due_at->diffForHumans(null, true);
    $props['overdueRows'][] = $item1;
}
$props['showOverdueTotal2'] = (bool) ($overdueTotal > $overdue->count());
if ($props['showOverdueTotal2']) {
    $props['ticketsIndexUrl'] = route('tickets.index', ['overdue' => 1]);
    $props['overdueTotal2'] = $overdueTotal;
}
$props['modal'] = self::data('components.modal', (['id' => 'event-modal', 'marker' => 'event-new', 'title' => 'Plan something', 'action' => route('calendar.events.store'), 'submit' => 'Add to calendar', 'note' => 'Your plans are private to you. A reminder pops up in the Support or CRM bell (as chosen in For) at the time you choose.', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('calendar._fields', (['event' => $blank, 'tz' => $tz, 'day' => $sk, 'reminders' => $reminders, 'scope' => 'event-new']) + get_defined_vars());
