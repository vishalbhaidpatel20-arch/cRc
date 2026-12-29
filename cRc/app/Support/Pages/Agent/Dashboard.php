<?php

use App\Support\NotificationPresenter;

$props['title'] = 'Agent dashboard';
$colors = ['critical' => '#d94b4b', 'high' => '#f0a23b', 'medium' => '#5b8def', 'low' => '#b5bcc6'];
$visibleTickets = NotificationPresenter::visibleTicketIds($notifications);
$props['before'] = Illuminate\Support\Str::of(auth()->user()->full_name)->before(' ');
$props['full_name'] = auth()->user()->full_name;
$props['openCount'] = $openCount;
$props['openCount2'] = Str::plural('ticket', $openCount);
$props['ticketsIndexUrl'] = route('tickets.index');
$props['ticketsIndexUrl2'] = route('tickets.index', ['new' => 1]);
$props['stat'] = self::data('components.stat', (['icon' => 'ticket', 'tone' => 'brand', 'value' => $openCount, 'label' => 'Open tickets', 'hint' => 'assigned to you', 'href' => route('tickets.index')]));
$props['stat2'] = self::data('components.stat', (['icon' => 'clock', 'tone' => $overdueCount > 0 ? 'bad' : 'good', 'value' => $overdueCount, 'label' => 'Overdue', 'hint' => $overdueCount > 0 ? 'past the due date' : 'nothing late', 'href' => route('tickets.index', ['overdue' => 1])]));
$props['stat3'] = self::data('components.stat', (['icon' => 'inbox', 'tone' => $notifications->count() > 0 ? 'info' : 'good', 'value' => $notifications->count(), 'label' => 'New assignments', 'hint' => $notifications->count() > 0 ? 'unread' : 'nothing new', 'href' => route('notifications.index')]));
$props['ticketsIndexUrl3'] = route('tickets.index');
$props['topTicketsRows'] = [];
foreach ($topTickets as $t) {
    $item1 = [];
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'ticket', 'id' => $t->ticket_id]) + get_defined_vars());
    $item1['title'] = $t->title;
    $item1['name'] = $t->company->name;
    $item1['priority'] = $t->priority;
    $item1['priority2'] = $t->priority;
    $props['topTicketsRows'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($notifications->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['count'] = $notifications->count();
}
$props['notificationsRows'] = [];
foreach ($notifications as $n) {
    $item1 = [];
    $p = NotificationPresenter::present($n, isset($visibleTickets[$n->data['ticket_id'] ?? 0]));
    $item1['notificationsOpenUrl'] = route('notifications.open', $n->id);
    $item1['text'] = $p['text'];
    $item1['showVisible'] = (bool) (! empty($n->data['priority']) && $p['visible']);
    if ($item1['showVisible']) {
        $item1['priority3'] = $n->data['priority'];
        $item1['priority4'] = $n->data['priority'];
    }
    $item1['showAssignedBy'] = (bool) (! empty($n->data['assigned_by']));
    if ($item1['showAssignedBy']) {
        $item1['assigned_by'] = $n->data['assigned_by'];
    }
    $item1['diffForHumans'] = $n->created_at->diffForHumans();
    $props['notificationsRows'][] = $item1;
}
$props['showIsNotEmpty2'] = (bool) ($notifications->isNotEmpty());
if ($props['showIsNotEmpty2']) {
    $props['notificationsReadUrl'] = route('notifications.read');
    $props['csrf_token'] = csrf_token();
}
$props['openCount3'] = $openCount;
$props['dashBars'] = self::data('partials.dash-bars', (['empty' => 'No open tickets. Nice work.', 'rows' => collect($colors)->map(fn ($c, $p) => [
    'label' => ucfirst($p), 'value' => (int) ($byPriority[$p] ?? 0), 'color' => $c, 'href' => route('tickets.index', ['priority' => $p]),
])->values()->all()]) + get_defined_vars());
