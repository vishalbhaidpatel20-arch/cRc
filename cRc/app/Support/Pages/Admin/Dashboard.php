<?php

use App\Models\Ticket;
use Illuminate\Support\Str;

$props['title'] = 'Admin dashboard';
$colors = ['critical' => '#d94b4b', 'high' => '#f0a23b', 'medium' => '#5b8def', 'low' => '#b5bcc6'];
$statusColors = ['open' => '#5B4BDB', 'in_progress' => '#2b9fd8', 'waiting' => '#f0a23b'];
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['before'] = Str::of(auth()->user()->full_name)->before(' ');
$props['full_name'] = auth()->user()->full_name;
$props['ticketsIndexUrl'] = route('tickets.index');
$props['adminProgressUrl'] = route('admin.progress');
$props['adminUsersIndexUrl'] = route('admin.users.index');
$props['templatesIndexUrl'] = route('templates.index');
$props['adminModulesIndexUrl'] = route('admin.modules.index');
$props['stat'] = self::data('components.stat', (['icon' => 'ticket', 'tone' => 'brand', 'value' => $cards['open'], 'label' => 'Open tickets', 'hint' => 'not yet resolved', 'href' => route('tickets.index')]));
$props['stat2'] = self::data('components.stat', (['icon' => 'inbox', 'tone' => $cards['unassigned'] > 0 ? 'warn' : 'good', 'value' => $cards['unassigned'], 'label' => 'Unassigned', 'hint' => $cards['unassigned'] > 0 ? 'need an owner' : 'all have an owner', 'href' => route('tickets.index', ['assigned' => 'unassigned'])]));
$props['stat3'] = self::data('components.stat', (['icon' => 'alert', 'tone' => $cards['critical'] > 0 ? 'bad' : 'good', 'value' => $cards['critical'], 'label' => 'Critical open', 'hint' => 'highest priority', 'href' => route('tickets.index', ['priority' => 'critical'])]));
$props['stat4'] = self::data('components.stat', (['icon' => 'clock', 'tone' => $cards['overdue'] > 0 ? 'bad' : 'good', 'value' => $cards['overdue'], 'label' => 'Overdue', 'hint' => 'past the due date', 'href' => route('tickets.index', ['overdue' => 1])]));
$props['stat5'] = self::data('components.stat', (['icon' => 'chat', 'tone' => 'info', 'value' => $cards['conversations_today'], 'label' => 'Conversations today', 'hint' => 'logged by the team', 'href' => route('interactions.index', ['from' => today()->toDateString()])]));
$stInfo = [
    'open' => ['#5B4BDB', '#ece9ff', '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>'],
    'in_progress' => ['#1d6fc4', '#e1efff', '<path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/>'],
    'waiting' => ['#c27c0e', '#fff1d6', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
    'resolved' => ['#0b7a4b', '#e1f5ea', '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
];
$stTotal = max(1, (int) $statusCounts->sum());
$stAt = 0;
$stStops = [];
foreach ($stInfo as $st => [$c]) {
    $share = (int) ($statusCounts[$st] ?? 0) / $stTotal * 100;
    $stStops[] = $c.' '.round($stAt, 2).'% '.round($stAt + $share, 2).'%';
    $stAt += $share;
}
$stRing = $statusCounts->sum() > 0 ? 'conic-gradient('.implode(',', $stStops).')' : '#eef0f3';
$props['sum'] = $statusCounts->sum();
$props['ticketsIndexUrl2'] = route('tickets.index', ['status' => 'all']);
$props['stRing'] = $stRing;
$props['ticketsIndexUrl3'] = route('tickets.index', ['status' => 'all']);
$props['sum2'] = $statusCounts->sum();
$props['stInfoRows'] = [];
foreach ($stInfo as $st => [$c, $bg, $icon]) {
    $item1 = [];
    $n = (int) ($statusCounts[$st] ?? 0);
    $item1['c'] = $c;
    $item1['bg'] = $bg;
    $item1['ticketsIndexUrl'] = route('tickets.index', ['status' => $st]);
    $item1['icon'] = $icon;
    $item1['n'] = $n;
    $item1['stTotal'] = round($n / $stTotal * 100);
    $item1['st'] = Ticket::statusLabel($st);
    $item1['stTotal2'] = round($n / $stTotal * 100);
    $props['stInfoRows'][] = $item1;
}
$props['adminProgressUrl2'] = route('admin.progress');
$props['eef0f3Rows'] = [];
foreach (['good' => ['Doing well', '#0b7a4b', '#e1f5ea'], 'attention' => ['Need attention', '#c92a2a', '#fde8e8'], 'idle' => ['Not active', '#b26b00', '#fff1d6'], 'free' => ['No work', '#52606d', '#eef0f3']] as $v => [$label, $c, $bg]) {
    $item1 = [];
    $item1['c2'] = $c;
    $item1['bg2'] = $bg;
    $item1['adminProgressUrl'] = route('admin.progress');
    $item1['v'] = (int) ($team[$v] ?? 0);
    $item1['label'] = $label;
    $props['eef0f3Rows'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($teamAttention->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['teamAttentionRows'] = [];
    foreach ($teamAttention as $r) {
        $item1 = [];
        $item1['implode'] = Str::of($r->agent->full_name)->explode(' ')->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
        $item1['adminUsersShowUrl'] = route('admin.users.show', $r->agent->user_id);
        $item1['full_name'] = $r->agent->full_name;
        $item1['reason'] = $r->reason;
        $props['teamAttentionRows'][] = $item1;
    }
} else {
}
$props['errorAssignedTo'] = (bool) ($errors->has('assigned_to'));
if ($props['errorAssignedTo']) {
    $message = $errors->first('assigned_to');
    $props['message'] = $message;
}
$props['queueTotal'] = $queueTotal > 0 ? 'warn' : 'good';
$props['queueTotal2'] = $queueTotal;
$props['queueTotal3'] = Str::plural('ticket', $queueTotal);
$props['queueRows'] = [];
foreach ($queue as $t) {
    $item1 = [];
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'ticket', 'id' => $t->ticket_id]) + get_defined_vars());
    $item1['title'] = $t->title;
    $item1['name'] = $t->company->name;
    $item1['full_name2'] = $t->contact->full_name;
    $item1['priority'] = $t->priority;
    $item1['priority2'] = $t->priority;
    $item1['isOverdue'] = $t->isOverdue() ? 'overdue' : 'muted';
    $item1['formattedDate'] = $t->due_at ? 'Due '.$t->due_at->format('j M') : $t->created_at->diffForHumans(null, true);
    $item1['ticketsAssignUrl'] = route('tickets.assign', $t);
    $item1['csrf_token'] = csrf_token();
    $item1['ticket_no2'] = $t->ticket_no;
    $item1['assignableRows'] = [];
    foreach ($assignable as $a) {
        $item2 = [];
        $item2['user_id'] = $a->user_id;
        $item2['full_name'] = $a->full_name;
        $item2['open_total'] = $a->open_total;
        $item1['assignableRows'][] = $item2;
    }
    $props['queueRows'][] = $item1;
}
$props['showQueueTotal'] = (bool) ($queueTotal > $queue->count());
if ($props['showQueueTotal']) {
    $props['ticketsIndexUrl4'] = route('tickets.index', ['assigned' => 'unassigned']);
    $props['queueTotal4'] = $queueTotal;
}
$props['open'] = $cards['open'];
$props['dashBars'] = self::data('partials.dash-bars', (['empty' => 'No open tickets right now.', 'rows' => collect($colors)->map(fn ($c, $p) => [
    'label' => ucfirst($p), 'value' => (int) ($byPriority[$p] ?? 0), 'color' => $c, 'href' => route('tickets.index', ['priority' => $p]),
])->values()->all()]) + get_defined_vars());
$props['dashBars2'] = self::data('partials.dash-bars', (['empty' => 'No open tickets right now.', 'rows' => collect($statusColors)->map(fn ($c, $s) => [
    'label' => ucfirst(str_replace('_', ' ', $s)), 'value' => (int) ($byStatus[$s] ?? 0), 'color' => $c, 'href' => route('tickets.index', ['status' => $s]),
])->values()->all()]) + get_defined_vars());
$props['colorsRows'] = [];
foreach ($colors as $p => $c) {
    $item1 = [];
    $item1['c3'] = $c;
    $item1['p'] = $p;
    $props['colorsRows'][] = $item1;
}
$props['workloadRows'] = [];
foreach ($workload as $a) {
    $item1 = [];
    $item1['full_name3'] = $a->full_name;
    $item1['showIsActive'] = (bool) (! ($a->is_active));
    $item1['pinButton2'] = self::data('partials.pin-button', (['type' => 'user', 'id' => $a->user_id]) + get_defined_vars());
    $item1['showOpenTotal'] = (bool) ($a->open_total > 0);
    if ($item1['showOpenTotal']) {
        $item1['maxOpen'] = round($a->open_total / $maxOpen * 100);
        $item1['critical'] = $a->critical;
        $item1['high'] = $a->high;
        $item1['medium'] = $a->medium;
        $item1['low'] = $a->low;
        $item1['colorsRows'] = [];
        foreach ($colors as $p => $c) {
            $item2 = [];
            $item2['showP'] = (bool) ($a->{$p} > 0);
            if ($item2['showP']) {
                $item2['p'] = $a->{$p};
                $item2['c'] = $c;
            }
            $item1['colorsRows'][] = $item2;
        }
    } else {
    }
    $item1['open_total'] = $a->open_total;
    $item1['overdue'] = $a->overdue > 0 ? 'overdue' : 'muted';
    $item1['overdue2'] = $a->overdue;
    $item1['ticketsIndexUrl2'] = route('tickets.index', ['assigned' => $a->user_id]);
    $props['workloadRows'][] = $item1;
}
$props['interactionsIndexUrl'] = route('interactions.index');
$props['conversationList'] = self::data('partials.conversation-list', (['interactions' => $recent, 'showContact' => true, 'showTicket' => true]) + get_defined_vars());
