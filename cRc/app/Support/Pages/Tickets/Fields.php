<?php

use App\Models\Ticket;

$props['showEditing'] = (bool) ($editing);
if ($props['showEditing']) {
    $props['name'] = $ticket->contact->company->name;
    $props['full_name'] = $ticket->contact->full_name;
} else {
    $props['contactsByCompanyRows'] = [];
    foreach ($contactsByCompany as $companyName => $contacts) {
        $item1 = [];
        $item1['companyName'] = $companyName;
        $item1['contactsRows'] = [];
        foreach ($contacts as $c) {
            $item2 = [];
            $item2['contact_id'] = $c->contact_id;
            $item2['selected'] = (bool) (old('contact_id', $ticket->contact_id) == $c->contact_id);
            $item2['full_name'] = $c->full_name;
            $item1['contactsRows'][] = $item2;
        }
        $props['contactsByCompanyRows'][] = $item1;
    }
    $props['errorContactId'] = (bool) ($errors->has('contact_id'));
    if ($props['errorContactId']) {
        $message = $errors->first('contact_id');
        $props['message'] = $message;
    }
}
$props['inputTitle'] = old('title', $ticket->title);
$props['errorTitle'] = (bool) ($errors->has('title'));
if ($props['errorTitle']) {
    $message = $errors->first('title');
    $props['message2'] = $message;
}
$props['inputDescription'] = old('description', $ticket->description);
$props['topics'] = [];
foreach (Ticket::TOPICS as $t) {
    $item1 = [];
    $item1['t'] = $t;
    $item1['selected'] = (bool) (old('topic', $ticket->topic) === $t);
    $item1['t2'] = $t;
    $props['topics'][] = $item1;
}
$props['priorities'] = [];
foreach (array_reverse(Ticket::PRIORITIES) as $p) {
    $item1 = [];
    $item1['p'] = $p;
    $item1['selected2'] = (bool) (old('priority', $ticket->priority) === $p);
    $item1['p2'] = $p;
    $props['priorities'][] = $item1;
}
$props['showEditing2'] = (bool) ($editing);
if ($props['showEditing2']) {
    $props['nextStatusesRows'] = [];
    foreach ([$ticket->status, ...$ticket->nextStatuses()] as $s) {
        $item1 = [];
        $item1['s'] = $s;
        $item1['selected3'] = (bool) (old('status', $ticket->status) === $s);
        $item1['s2'] = Ticket::statusLabel($s);
        $props['nextStatusesRows'][] = $item1;
    }
}
$props['formattedDate'] = old('due_at', $ticket->due_at?->format('Y-m-d\TH:i'));
$props['errorDueAt'] = (bool) ($errors->has('due_at'));
if ($props['errorDueAt']) {
    $message = $errors->first('due_at');
    $props['message3'] = $message;
}
$props['showIsAdmin'] = (bool) (! $editing && $isAdmin);
if ($props['showIsAdmin']) {
    $props['agentsRows'] = [];
    foreach ($agents as $a) {
        $item1 = [];
        $item1['user_id'] = $a->user_id;
        $item1['selected4'] = (bool) (old('assigned_to') == $a->user_id);
        $item1['full_name'] = $a->full_name;
        $props['agentsRows'][] = $item1;
    }
    $props['errorAssignedTo'] = (bool) ($errors->has('assigned_to'));
    if ($props['errorAssignedTo']) {
        $message = $errors->first('assigned_to');
        $props['message4'] = $message;
    }
} else {
    $props['showEditing3'] = (bool) (! $editing);
}
