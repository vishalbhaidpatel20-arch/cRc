<?php

use App\Models\Interaction;
use App\Models\Ticket;

$props['title'] = 'Conversations';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = request('q');
$props['channels'] = [];
foreach (Interaction::CHANNELS as $ch) {
    $item1 = [];
    $item1['ch'] = $ch;
    $item1['selected'] = (bool) (request('channel') === $ch);
    $item1['ch2'] = $ch;
    $props['channels'][] = $item1;
}
$props['topics'] = [];
foreach (Interaction::TOPICS as $tp) {
    $item1 = [];
    $item1['tp'] = $tp;
    $item1['selected2'] = (bool) (request('topic') === $tp);
    $item1['tp2'] = str_replace('_', ' ', $tp);
    $props['topics'][] = $item1;
}
$props['showIsAdmin'] = (bool) (auth()->user()->isAdmin());
if ($props['showIsAdmin']) {
    $props['usersRows'] = [];
    foreach ($users as $u) {
        $item1 = [];
        $item1['user_id'] = $u->user_id;
        $item1['selected3'] = (bool) (request('user_id') == $u->user_id);
        $item1['full_name'] = $u->full_name;
        $props['usersRows'][] = $item1;
    }
}
$props['checked'] = (bool) (request()->boolean('mine'));
$props['from'] = request('from');
$props['to'] = request('to');
$props['interactionsRows'] = [];
foreach ($interactions as $i) {
    $item1 = [];
    $item1['interaction_id'] = $i->interaction_id;
    $item1['formattedDate'] = $i->interaction_at->format('d M Y H:i');
    $item1['whenLabel'] = $i->whenLabel();
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'interaction', 'id' => $i->interaction_id]) + get_defined_vars());
    $item1['channelIcon'] = self::data('partials.channel-icon', (['channel' => $i->channel]) + get_defined_vars());
    $item1['channel'] = Interaction::channelLabel($i->channel);
    $item1['direction'] = $i->direction;
    $item1['contactsShowUrl'] = route('contacts.show', $i->contact);
    $item1['full_name2'] = $i->contact->full_name;
    $item1['summary'] = $i->summary;
    $item1['topic'] = $i->topic;
    $item1['topic2'] = ucfirst(str_replace('_', ' ', $i->topic));
    $item1['showTicket'] = (bool) ($i->ticket);
    if ($item1['showTicket']) {
        $item1['ticketsShowUrl'] = route('tickets.show', $i->ticket);
        $item1['ticket_no'] = $i->ticket->ticket_no;
    } else {
        $item1['showTicketId'] = (bool) ($i->ticket_id);
        if ($item1['showTicketId']) {
        } else {
        }
    }
    $item1['showTicket2'] = (bool) ($i->ticket);
    if ($item1['showTicket2']) {
        $item1['status'] = $i->ticket->status;
        $item1['status2'] = Ticket::statusLabel($i->ticket->status);
    } else {
    }
    $item1['full_name3'] = $i->user->full_name;
    $props['interactionsRows'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $interactions]) + get_defined_vars());
