<?php

use App\Models\Ticket;

$props['title'] = $company->name;
$isAdmin = auth()->user()->isAdmin();
$props['companyLogo'] = self::data('partials.company-logo', (['company' => $company, 'class' => 'co-avatar']) + get_defined_vars());
$props['name'] = $company->name;
$props['is_active'] = $company->is_active ? 'on' : 'off';
$props['is_active2'] = $company->is_active ? 'Active' : 'Inactive';
$props['company_code'] = $company->company_code;
$props['industry'] = $company->industry ?: 'No industry';
$props['city'] = $company->city ?: 'No city';
$props['email'] = $company->email ?: 'No email';
$props['phone'] = $company->phone ?: 'No phone';
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['companiesEditUrl'] = route('companies.edit', $company);
    $props['companiesActiveUrl'] = route('companies.active', $company);
    $props['csrf_token'] = csrf_token();
    $props['is_active3'] = $company->is_active ? 'Deactivate' : 'Activate';
}
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['fb37aRows'] = [];
foreach (['open' => '#5B4BDB', 'in_progress' => '#2b9fd8', 'waiting' => '#f0a23b', 'resolved' => '#2fb37a'] as $s => $color) {
    $item1 = [];
    $item1['color'] = $color;
    $item1['ticketsIndexUrl'] = route('tickets.index', ['status' => $s, 'company_id' => $company->company_id]);
    $item1['count'] = $tickets->where('status', $s)->count();
    $item1['s'] = $s === 'in_progress' ? 'Working' : Ticket::statusLabel($s);
    $props['fb37aRows'][] = $item1;
}
$props['name2'] = $company->name;
$props['showIsAdmin2'] = (bool) ($isAdmin);
if ($props['showIsAdmin2']) {
    $props['contactsIndexUrl'] = route('contacts.index', ['new' => 1, 'company_id' => $company->company_id]);
}
$props['contactsRows'] = [];
foreach ($contacts as $ct) {
    $item1 = [];
    $item1['contactsShowUrl'] = route('contacts.show', $ct);
    $item1['full_name'] = $ct->full_name;
    $item1['showIsPrimary'] = (bool) ($ct->is_primary);
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'contact', 'id' => $ct->contact_id]) + get_defined_vars());
    $item1['position'] = $ct->position;
    $item1['phone'] = $ct->phone;
    $item1['email'] = $ct->email;
    $item1['is_active'] = $ct->is_active ? 'on' : 'off';
    $item1['is_active2'] = $ct->is_active ? 'Active' : 'Inactive';
    $props['contactsRows'][] = $item1;
}
$props['count'] = $tickets->count();
$props['ticketsIndexUrl'] = route('tickets.index', ['status' => 'all', 'company_id' => $company->company_id]);
$props['showIsAdmin3'] = (bool) ($isAdmin);
$props['ticketsRows'] = [];
foreach ($tickets as $t) {
    $item1 = [];
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['pinButton2'] = self::data('partials.pin-button', (['type' => 'ticket', 'id' => $t->ticket_id]) + get_defined_vars());
    $item1['title'] = $t->title;
    $item1['showDescription'] = (bool) ($t->description);
    if ($item1['showDescription']) {
        $item1['description'] = $t->description;
    }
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
    $item1['showDueAt'] = (bool) ($t->due_at);
    if ($item1['showDueAt']) {
        $item1['isOverdue'] = $t->isOverdue() ? 'overdue' : 'muted';
        $item1['formattedDate'] = $t->due_at->format('j M Y');
    } else {
    }
    $item1['formattedDate2'] = $t->created_at->format('j M Y');
    $item1['formattedDate3'] = $t->updated_at->format('j M');
    $props['ticketsRows'][] = $item1;
}
if (! $props['ticketsRows']) {
    $props['isAdmin'] = $isAdmin ? 9 : 8;
}
$props['showIsAdmin4'] = (bool) ($isAdmin);
if ($props['showIsAdmin4']) {
    $props['modal'] = self::data('components.modal', (['id' => 'company-edit-modal', 'marker' => 'company-edit', 'title' => 'Edit company', 'action' => route('companies.update', $company), 'method' => 'PUT', 'submit' => 'Save changes', 'note' => 'Code: '.$company->company_code]));
    $props['fields'] = self::data('companies._fields', get_defined_vars());
}
