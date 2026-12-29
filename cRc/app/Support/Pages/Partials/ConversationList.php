<?php

use App\Models\Interaction;

$props['interactionsRows'] = [];
foreach ($interactions as $i) {
    $item1 = [];
    $item1['channelIcon'] = self::data('partials.channel-icon', (['channel' => $i->channel]) + get_defined_vars());
    $item1['channel'] = Interaction::channelLabel($i->channel);
    $item1['direction'] = $i->direction;
    $item1['showContact'] = (bool) ($showContact ?? false);
    if ($item1['showContact']) {
        $item1['full_name'] = $i->contact->full_name;
    }
    $item1['formattedDate'] = $i->interaction_at->format('d M Y H:i');
    $item1['whenLabel'] = $i->whenLabel();
    $item1['summary'] = $i->summary;
    $item1['topic'] = $i->topic;
    $item1['topic2'] = ucfirst(str_replace('_', ' ', $i->topic));
    $item1['showTicket'] = (bool) ($showTicket ?? false);
    if ($item1['showTicket']) {
        $item1['showTicket'] = (bool) ($i->ticket);
        if ($item1['showTicket']) {
            $item1['ticketsShowUrl'] = route('tickets.show', $i->ticket);
            $item1['ticket_no'] = $i->ticket->ticket_no;
        } else {
            $item1['showTicketId'] = (bool) ($i->ticket_id);
        }
    }
    $item1['full_name2'] = $i->user->full_name;
    $props['interactionsRows'][] = $item1;
}
