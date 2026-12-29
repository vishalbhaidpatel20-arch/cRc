<?php

use App\Support\UserTime;

$groups = [
    'good' => ['Doing well', 'pg-good', '✓', 'Working, nothing late'],
    'attention' => ['Needs attention', 'pg-bad', '!', 'Overdue tickets or unfinished due work'],
    'idle' => ['Not active', 'pg-warn', '…', 'Open tickets, nothing logged'],
    'free' => ['No work assigned', 'pg-free', '–', 'Nothing open'],
];
$byVerdict = $rows->groupBy('verdict');
// Inside a group: Doing well = most work done first; the others = most overdue (then most open) first; then by name.
$byVerdict = $byVerdict->map(fn ($g, $v) => $g->sort(fn ($a, $b) => $v === 'good'
    ? [$b->resolved + $b->conversations, $a->agent->full_name] <=> [$a->resolved + $a->conversations, $b->agent->full_name]
    : [$b->overdue_tickets, $b->open, $a->agent->full_name] <=> [$a->overdue_tickets, $a->open, $b->agent->full_name])->values());
$period = $days === 7 ? $from->format('j M').' – '.$day->format('j M Y') : $day->format('l, j F Y').($isToday ? ' (today)' : '');
$maxOpen = max(1, (int) $rows->max('open'));
$initials = fn ($name) => collect(explode(' ', $name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');

// Export only the fields the report displays. Never serialize the agent models.
$date = $day->toDateString();
$range = $days === 7 ? ['days' => 7] : [];
$report = [
    'date' => $date,
    'today' => now(UserTime::zone())->toDateString(),
    'period' => $period,
    'days' => $days,
    'dayUrl' => route('admin.progress', ['date' => $date]),
    'weekUrl' => route('admin.progress', ['date' => $date, 'days' => 7]),
    'previous' => route('admin.progress', ['date' => $previous] + $range),
    'next' => $next ? route('admin.progress', ['date' => $next] + $range) : null,
    'todayUrl' => route('admin.progress', $range),
    'maxOpen' => $maxOpen,
    'groups' => [],
];
foreach ($groups as $key => [$label, $tone, $mark, $hint]) {
    $agents = $byVerdict->get($key, collect())->map(fn ($r) => [
        'id' => $r->agent->user_id,
        'name' => $r->agent->full_name,
        'initials' => $initials($r->agent->full_name),
        'url' => route('admin.users.show', $r->agent->user_id),
        'reason' => $r->reason,
        'resolved' => $r->resolved,
        'conversations' => $r->conversations,
        'open' => $r->open,
        'overdue_tickets' => $r->overdue_tickets,
        'planned' => $r->planned,
        'plan_done' => $r->plan_done,
        'plan_percent' => $r->plan_percent,
    ]);
    $report['groups'][] = compact('key', 'label', 'tone', 'mark', 'hint') + ['rows' => $agents];
}
$props = $report;
$props['title'] = 'Team progress';
