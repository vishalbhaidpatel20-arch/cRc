<?php

use App\Models\Ticket;
use Illuminate\Support\Arr;

$isAdmin = auth()->user()->isAdmin();
$highlight = session('highlight');
$props['title'] = $isAdmin ? 'Tickets' : 'My tickets';
$props['statusCards'] = self::data('partials.status-cards', (['cards' => [
    ['label' => 'All tickets', 'count' => $counts['all'], 'tone' => 'all', 'url' => route('tickets.index', ['status' => 'all']), 'on' => $status === 'all'],
    ['label' => 'Open', 'count' => $counts['open'], 'tone' => 'blue', 'url' => route('tickets.index'), 'on' => $status === 'open'],
    ['label' => 'In progress', 'count' => $counts['in_progress'], 'tone' => 'violet', 'url' => route('tickets.index', ['status' => 'in_progress']), 'on' => $status === 'in_progress'],
    ['label' => 'Waiting', 'count' => $counts['waiting'], 'tone' => 'amber', 'url' => route('tickets.index', ['status' => 'waiting']), 'on' => $status === 'waiting'],
    ['label' => 'Resolved', 'count' => $counts['resolved'], 'tone' => 'green', 'url' => route('tickets.index', ['status' => 'resolved']), 'on' => $status === 'resolved'],
]]) + get_defined_vars());
$props['isAdmin'] = $isAdmin ? 'Tickets' : 'My tickets';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['showStatus'] = (bool) ($status !== 'open');
if ($props['showStatus']) {
    $props['status'] = $status;
}
$props['q'] = request('q');
$props['priorities'] = [];
foreach (array_reverse(Ticket::PRIORITIES) as $p) {
    $item1 = [];
    $item1['p'] = $p;
    $item1['selected'] = (bool) (request('priority') === $p);
    $item1['p2'] = ucfirst($p);
    $props['priorities'][] = $item1;
}
$props['companiesRows'] = [];
foreach ($companies as $c) {
    $item1 = [];
    $item1['company_id'] = $c->company_id;
    $item1['selected2'] = (bool) (request('company_id') == $c->company_id);
    $item1['name'] = $c->name;
    $props['companiesRows'][] = $item1;
}
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['selected'] = (bool) (request('assigned') === 'unassigned');
    $props['agentsRows'] = [];
    foreach ($agents as $a) {
        $item1 = [];
        $item1['user_id'] = $a->user_id;
        $item1['selected3'] = (bool) (request('assigned') == $a->user_id);
        $item1['full_name'] = $a->full_name;
        $props['agentsRows'][] = $item1;
    }
}
$props['checked'] = (bool) (request()->boolean('overdue'));
$props['ticketsCreateUrl'] = route('tickets.create');
$props['showIsAdmin2'] = (bool) ($isAdmin);
$props['ticketsRows'] = [];
foreach ($tickets as $t) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $t->ticket_id]);
    $item1['ticket_id'] = $t->ticket_id;
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['showHighlight'] = (bool) ($highlight === $t->ticket_id);
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'ticket', 'id' => $t->ticket_id]) + get_defined_vars());
    $item1['title'] = $t->title;
    $item1['name2'] = $t->company->name;
    $item1['full_name2'] = $t->contact->full_name;
    $item1['topic'] = $t->topic;
    $item1['topic2'] = ucfirst($t->topic);
    $item1['priority'] = $t->priority;
    $item1['priority2'] = $t->priority;
    $item1['status'] = $t->status;
    $item1['status2'] = Ticket::statusLabel($t->status);
    $item1['showIsAdmin'] = (bool) ($isAdmin);
    if ($item1['showIsAdmin']) {
        $item1['assignee'] = $t->assignee ? e($t->assignee->full_name) : '<span class="muted">Unassigned</span>';
    }
    $item1['isOverdue'] = $t->isOverdue() ? 'overdue' : 'muted';
    $item1['formattedDate'] = $t->due_at?->format('d M Y') ?? '-';
    $props['ticketsRows'][] = $item1;
}
if (! $props['ticketsRows']) {
    $props['isAdmin2'] = $isAdmin ? 8 : 7;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $tickets]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'ticket-modal', 'marker' => 'ticket', 'title' => 'New ticket', 'action' => route('tickets.store'), 'submit' => 'Create ticket', 'wide' => true, 'open' => request()->boolean('new')]));
$props['fields'] = self::data('tickets._fields', (['ticket' => $newTicket, 'editing' => false]) + get_defined_vars());
