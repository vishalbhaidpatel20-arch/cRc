<?php

use App\Models\Ticket;
use App\Support\UserTime;

$props['title'] = $agent->full_name;
$zone = UserTime::zone(request());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['userAvatar'] = self::data('partials.user-avatar', (['class' => 'avatar xl', 'user' => $agent]) + get_defined_vars());
$props['full_name'] = $agent->full_name;
$props['designation'] = $agent->designation ?: 'Support agent';
$props['is_active'] = $agent->is_active ? 'green' : 'late';
$props['is_active2'] = $agent->is_active ? 'Active' : 'Inactive';
$props['showPhone'] = (bool) ($agent->phone);
if ($props['showPhone']) {
    $props['phone'] = preg_replace('/[^0-9+]/', '', $agent->phone);
}
$props['email'] = $agent->email;
$props['showWhatsappNo'] = (bool) ($agent->whatsapp_no);
if ($props['showWhatsappNo']) {
    $props['whatsapp_no'] = preg_replace('/\D/', '', $agent->whatsapp_no);
}
$props['companyName'] = $agent->companyName();
$props['department'] = $agent->department ?: '-';
$props['phone2'] = $agent->phone ?: '-';
$props['whatsapp_no2'] = $agent->whatsapp_no ? ($agent->whatsapp_no === $agent->phone ? 'Same as phone' : $agent->whatsapp_no) : '-';
$props['email2'] = $agent->email;
$props['all_companies'] = $agent->all_companies ? 'All companies' : $agent->companies->count().' selected';
$props['formattedDate'] = UserTime::local($agent->created_at, $zone)->format('j M Y');
$props['full_name2'] = $creator?->full_name ?? '-';
$props['formattedDate2'] = $conversations->first()?->interaction_at ? UserTime::local($conversations->first()->interaction_at, $zone)->format('j M Y, H:i') : 'Never';
$props['showAllCompanies'] = (bool) (! ($agent->all_companies));
if ($props['showAllCompanies']) {
    $props['companiesRows'] = [];
    foreach ($agent->companies as $c) {
        $item1 = [];
        $item1['companiesShowUrl'] = route('companies.show', $c);
        $item1['name'] = $c->name;
        $props['companiesRows'][] = $item1;
    }
}
$props['adminProgressUrl'] = route('admin.progress');
$props['ticketsIndexUrl'] = route('tickets.index', ['assigned' => $agent->user_id]);
$props['adminUsersIndexUrl'] = route('admin.users.index');
$props['open'] = $stats['open'];
$props['overdue'] = $stats['overdue'] > 0 ? '#d94b4b' : '#2fb37a';
$props['overdue2'] = $stats['overdue'];
$props['resolved_week'] = $stats['resolved_week'];
$props['resolved_total'] = $stats['resolved_total'];
$props['count'] = $tickets->count();
$props['ticketsRows'] = [];
foreach ($tickets as $t) {
    $item1 = [];
    $item1['ticketsShowUrl'] = route('tickets.show', $t);
    $item1['ticket_no'] = $t->ticket_no;
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'ticket', 'id' => $t->ticket_id]) + get_defined_vars());
    $item1['title'] = $t->title;
    $item1['name2'] = $t->company->name;
    $item1['full_name'] = $t->contact->full_name;
    $item1['priority'] = $t->priority;
    $item1['priority2'] = $t->priority;
    $item1['status'] = $t->status;
    $item1['status2'] = Ticket::statusLabel($t->status);
    $item1['showDueAt'] = (bool) ($t->due_at);
    if ($item1['showDueAt']) {
        $item1['isOverdue'] = $t->isOverdue() ? 'overdue' : 'muted';
        $item1['formattedDate'] = $t->due_at->format('j M Y');
    } else {
    }
    $props['ticketsRows'][] = $item1;
}
if (! $props['ticketsRows']) {
    $props['full_name3'] = $agent->full_name;
}
$props['interactionsIndexUrl'] = route('interactions.index', ['user_id' => $agent->user_id]);
$props['conversationList'] = self::data('partials.conversation-list', (['interactions' => $conversations, 'showContact' => true, 'showTicket' => true]) + get_defined_vars());
