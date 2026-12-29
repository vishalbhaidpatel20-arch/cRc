<?php

use App\Models\Interaction;
use App\Models\Ticket;
use Illuminate\Support\ViewErrorBag;

$fromPopup = (bool) old('_modal');
$errors = $fromPopup ? new ViewErrorBag : $errors;
$typed = fn ($key, $default = null) => $fromPopup ? $default : old($key, $default);
$pickedChannel = $typed('channel', $selected?->channel ?? 'call');
$props['action'] = $action;
$props['csrf_token'] = csrf_token();
$props['channels'] = [];
foreach (Interaction::CHANNELS as $ch) {
    $item1 = [];
    $item1['ch'] = $ch;
    $item1['selected'] = (bool) ($pickedChannel === $ch);
    $item1['ch2'] = Interaction::channelLabel($ch);
    $props['channels'][] = $item1;
}
$props['directions'] = [];
foreach (Interaction::DIRECTIONS as $d) {
    $item1 = [];
    $item1['d'] = $d;
    $item1['selected2'] = (bool) ($typed('direction', $selected ? 'outbound' : 'inbound') === $d);
    $item1['d2'] = ucfirst($d);
    $props['directions'][] = $item1;
}
$props['topics'] = [];
foreach (Interaction::TOPICS as $tp) {
    $item1 = [];
    $item1['tp'] = $tp;
    $item1['selected3'] = (bool) ($typed('topic', $selected?->category ?? $defaultTopic ?? 'query') === $tp);
    $item1['tp2'] = ucfirst(str_replace('_', ' ', $tp));
    $props['topics'][] = $item1;
}
$props['topicRows'] = [];
foreach (['channel', 'direction', 'topic'] as $f) {
    $item1 = [];
    $item1['errorF'] = (bool) ($errors->has($f));
    if ($item1['errorF']) {
        $message = $errors->first($f);
        $item1['message'] = $message;
    }
    $props['topicRows'][] = $item1;
}
$props['showContactChoices'] = (bool) (isset($contactChoices));
if ($props['showContactChoices']) {
    $props['contactChoicesRows'] = [];
    foreach ($contactChoices as $c) {
        $item1 = [];
        $item1['contact_id'] = $c->contact_id;
        $item1['selected4'] = (bool) ($typed('contact_id', $defaultContactId ?? null) == $c->contact_id);
        $item1['full_name'] = $c->full_name;
        $props['contactChoicesRows'][] = $item1;
    }
    $props['errorContactId'] = (bool) ($errors->has('contact_id'));
    if ($props['errorContactId']) {
        $message = $errors->first('contact_id');
        $props['message'] = $message;
    }
}
$props['showTicketChoices'] = (bool) (isset($ticketChoices));
if ($props['showTicketChoices']) {
    $props['ticketChoicesRows'] = [];
    foreach ($ticketChoices as $t) {
        $item1 = [];
        $item1['ticket_id'] = $t->ticket_id;
        $item1['status'] = Ticket::statusLabel($t->status);
        $item1['nextStatuses'] = implode(',', $t->nextStatuses());
        $item1['selected5'] = (bool) ($typed('ticket_id') == $t->ticket_id);
        $item1['ticket_no'] = $t->ticket_no;
        $item1['title'] = $t->title;
        $props['ticketChoicesRows'][] = $item1;
    }
    $props['errorTicketId'] = (bool) ($errors->has('ticket_id'));
    if ($props['errorTicketId']) {
        $message = $errors->first('ticket_id');
        $props['message2'] = $message;
    }
}
$props['showTicketChoices2'] = (bool) (isset($currentStatus) || isset($ticketChoices));
if ($props['showTicketChoices2']) {
    $props['currentStatus'] = isset($currentStatus) ? 'Keep as '.Ticket::statusLabel($currentStatus) : 'No change';
    $props['currentStatusRows'] = [];
    foreach (isset($currentStatus) ? (new Ticket(['status' => $currentStatus]))->nextStatuses() : array_slice(Ticket::STATUSES, 1) as $s) {
        $item1 = [];
        $item1['s'] = $s;
        $item1['selected6'] = (bool) ($typed('ticket_status') === $s);
        $item1['s2'] = Ticket::statusLabel($s);
        $props['currentStatusRows'][] = $item1;
    }
    $props['errorTicketStatus'] = (bool) ($errors->has('ticket_status'));
    if ($props['errorTicketStatus']) {
        $message = $errors->first('ticket_status');
        $props['message3'] = $message;
    }
}
$props['templatesRows'] = [];
foreach ($templates as $tpl) {
    $item1 = [];
    $item1['template_id'] = $tpl->template_id;
    $item1['body'] = $renderedAll[$tpl->template_id]['body'] ?? '';
    $item1['subject'] = $renderedAll[$tpl->template_id]['subject'] ?? '';
    $item1['channel'] = $tpl->channel;
    $item1['category'] = $tpl->category;
    $item1['selected7'] = (bool) ($selected?->template_id === $tpl->template_id);
    $item1['name'] = $tpl->name;
    $item1['channel2'] = $tpl->channel;
    $props['templatesRows'][] = $item1;
}
$props['showSubject'] = (bool) ($selected && $rendered['subject']);
if ($props['showSubject']) {
    $props['subject'] = $rendered['subject'];
}
$props['body'] = $typed('summary', $rendered['body'] ?? '');
$props['errorSummary'] = (bool) ($errors->has('summary'));
if ($props['errorSummary']) {
    $message = $errors->first('summary');
    $props['message4'] = $message;
}
$props['interaction_at'] = $typed('interaction_at');
$props['errorInteractionAt'] = (bool) ($errors->has('interaction_at'));
if ($props['errorInteractionAt']) {
    $message = $errors->first('interaction_at');
    $props['message5'] = $message;
}
$props['anchorUrl'] = $anchorUrl;
$props['templatesRows2'] = [];
foreach ($templates as $tpl) {
    $item1 = [];
    $item1['template_id2'] = $tpl->template_id;
    $item1['name2'] = $tpl->name;
    $item1['channel3'] = $tpl->channel;
    $props['templatesRows2'][] = $item1;
}
