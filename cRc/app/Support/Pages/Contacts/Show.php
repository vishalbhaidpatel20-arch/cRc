<?php

use App\Models\Interaction;
use Illuminate\Support\Str;

$props['title'] = $contact->full_name;
$isAdmin = auth()->user()->isAdmin();
$prefers = trim(Interaction::channelLabel($contact->preferred_channel).($contact->profile?->preferred_time ? ', '.$contact->profile->preferred_time : ''));
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['initials'] = $contact->initials();
$props['full_name'] = $contact->full_name;
$props['position'] = $contact->position ?: 'No position';
$props['showIsPrimary'] = (bool) ($contact->is_primary);
$props['showIsActive'] = (bool) (! ($contact->is_active));
$props['showPhone'] = (bool) ($contact->phone);
if ($props['showPhone']) {
    $props['phone'] = preg_replace('/[^0-9+]/', '', $contact->phone);
    $props['is_active'] = ($contact->is_active) ? ('call-log-modal') : null;
}
$props['email'] = $contact->email;
$props['is_active2'] = ($contact->is_active) ? ('email-modal') : null;
$props['showWhatsappNo'] = (bool) ($contact->whatsapp_no);
if ($props['showWhatsappNo']) {
    $props['whatsapp_no'] = preg_replace('/\D/', '', $contact->whatsapp_no);
}
$props['companiesShowUrl'] = route('companies.show', $contact->company);
$props['name'] = $contact->company->name;
$props['business_name'] = $contact->business_name ?: '-';
$props['department'] = $contact->department ?: '-';
$props['phone2'] = $contact->phone ?: '-';
$props['whatsapp_no2'] = $contact->whatsapp_no ? ($contact->whatsapp_no === $contact->phone ? 'Same as phone' : $contact->whatsapp_no) : '-';
$props['email2'] = $contact->email;
$props['product_role'] = ucfirst(str_replace('_', ' ', $contact->product_role));
$props['prefers'] = $prefers;
$props['formattedDate'] = $contact->last_contacted_at?->format('j M Y, H:i') ?? 'Never';
$props['modulesRows'] = [];
foreach ($contact->modules as $m) {
    $item1 = [];
    $item1['name'] = $m->name;
    $props['modulesRows'][] = $item1;
}
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['contactsEditUrl'] = route('contacts.edit', $contact);
    $props['contactsActiveUrl'] = route('contacts.active', $contact);
    $props['csrf_token'] = csrf_token();
    $props['is_active3'] = $contact->is_active ? 'Deactivate' : 'Activate';
}
$props['ticketsIndexUrl'] = route('tickets.index', ['new' => 1, 'contact_id' => $contact->contact_id]);
$props['showIsActive2'] = (bool) ($contact->is_active);
if ($props['showIsActive2']) {
    $props['conversationPanel'] = self::data('partials.conversation-panel', ([
        'action' => route('contacts.interactions.store', $contact),
        'anchorUrl' => route('contacts.show', $contact).'#log-conversation',
        'ticketChoices' => $linkableTickets,
    ]) + get_defined_vars());
}
$props['interactionCount'] = $interactionCount;
$props['interactionCount2'] = Str::plural('conversation', $interactionCount);
$props['conversationList'] = self::data('partials.conversation-list', (['interactions' => $interactions, 'showTicket' => true]) + get_defined_vars());
$props['showInteractionCount'] = (bool) ($interactionCount > $interactions->count());
if ($props['showInteractionCount']) {
    $props['interactionsIndexUrl'] = route('interactions.index', ['contact_id' => $contact->contact_id]);
    $props['interactionCount3'] = $interactionCount;
    $props['full_name2'] = $contact->full_name;
}
$props['showIsActive3'] = (bool) ($contact->is_active);
if ($props['showIsActive3']) {
    $props['reach'] = self::data('contacts._reach', get_defined_vars());
}
$props['showIsAdmin2'] = (bool) ($isAdmin);
if ($props['showIsAdmin2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'contact-edit-modal', 'marker' => 'contact-edit', 'title' => 'Edit contact', 'action' => route('contacts.update', $contact), 'method' => 'PUT', 'submit' => 'Save changes', 'wide' => true]));
    $props['fields'] = self::data('contacts._fields', get_defined_vars());
}
