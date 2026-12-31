<?php

use App\Models\Ticket;
use Illuminate\Support\Str;

$isAdmin = auth()->user()->isAdmin();
$props['pageTitle'] = $ticket->ticket_no;
$props['ticket_no'] = $ticket->ticket_no;
$props['title'] = $ticket->title;
$props['previousTicketUrl'] = $adjacent['previous'] ? route('tickets.show', $adjacent['previous']) : null;
$props['nextTicketUrl'] = $adjacent['next'] ? route('tickets.show', $adjacent['next']) : null;
$props['ticketsEditUrl'] = route('tickets.edit', $ticket);
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['priority'] = $ticket->priority;
$props['priority2'] = $ticket->priority;
$props['status'] = Ticket::statusLabel($ticket->status);
$props['topic'] = $ticket->topic;
$props['companiesShowUrl'] = route('companies.show', $ticket->company);
$props['name'] = $ticket->company->name;
$props['contactsShowUrl'] = route('contacts.show', $ticket->contact);
$props['full_name'] = $ticket->contact->full_name;
$props['phone'] = $ticket->contact->phone ?: '-';
$props['email'] = $ticket->contact->email ?: '-';
$props['assignee'] = $ticket->assignee ? e($ticket->assignee->full_name) : '<span class="muted">Unassigned</span>';
$props['showIsOverdue'] = (bool) ($ticket->isOverdue());
if ($props['showIsOverdue']) {
    $props['formattedDate'] = $ticket->due_at?->format('d M Y H:i');
} else {
    $props['formattedDate2'] = $ticket->due_at?->format('d M Y H:i') ?? '-';
}
$props['formattedDate3'] = $ticket->created_at?->format('d M Y H:i');
$props['showDescription'] = (bool) ($ticket->description);
if ($props['showDescription']) {
    $props['description'] = $ticket->description;
}
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['assigned_to'] = $ticket->assigned_to ? 'Reassign' : 'Assign';
    $props['ticketsAssignUrl'] = route('tickets.assign', $ticket);
    $props['csrf_token'] = csrf_token();
    $props['agentsRows'] = [];
    foreach ($agents as $a) {
        $item1 = [];
        $item1['user_id'] = $a->user_id;
        $item1['selected'] = (bool) (old('assigned_to') == $a->user_id);
        $item1['full_name'] = $a->full_name;
        $props['agentsRows'][] = $item1;
    }
    $props['inputReason'] = old('reason');
    $props['assigned_to2'] = $ticket->assigned_to ? 'Reassign' : 'Assign';
    $props['errorAssignedTo'] = (bool) ($errors->has('assigned_to'));
    if ($props['errorAssignedTo']) {
        $message = $errors->first('assigned_to');
        $props['message'] = $message;
    }
}
$props['historyRows'] = [];
foreach ($history as $h) {
    $item1 = [];
    $item1['formattedDate'] = $h->assigned_at->format('d M Y H:i');
    $item1['full_name2'] = $h->fromUser?->full_name ?? '-';
    $item1['full_name3'] = $h->toUser?->full_name ?? '-';
    $item1['full_name4'] = $h->assignedBy?->full_name;
    $item1['reason'] = $h->reason;
    $props['historyRows'][] = $item1;
}
$props['conversationPanel'] = self::data('partials.conversation-panel', ([
    'action' => route('tickets.interactions.store', $ticket),
    'anchorUrl' => route('tickets.show', $ticket).'#log-conversation',
    'contactChoices' => $panelContacts,
    'defaultContactId' => $ticket->contact_id,
    'defaultTopic' => $ticket->topic,
    'currentStatus' => $ticket->status,
]) + get_defined_vars());
$props['count'] = $interactions->count();
$props['count2'] = Str::plural('conversation', $interactions->count());
$props['conversationList'] = self::data('partials.conversation-list', (['interactions' => $interactions, 'showContact' => true]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'ticket-edit-modal', 'marker' => 'ticket-edit', 'title' => 'Edit '.$ticket->ticket_no, 'action' => route('tickets.update', $ticket), 'method' => 'PUT', 'submit' => 'Save changes', 'wide' => true]));
$props['fields'] = self::data('tickets._fields', (['editing' => true]) + get_defined_vars());
