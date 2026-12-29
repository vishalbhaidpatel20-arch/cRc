<?php

use App\Models\Interaction;

$typed = fn ($key, $default = null) => old('_modal') === $marker ? old($key, $default) : $default;
$props['marker'] = $marker;
$props['marker2'] = $marker;
$props['topics'] = [];
foreach (Interaction::TOPICS as $tp) {
    $item1 = [];
    $item1['tp'] = $tp;
    $item1['selected'] = (bool) ($typed('topic', 'query') === $tp);
    $item1['tp2'] = ucfirst(str_replace('_', ' ', $tp));
    $props['topics'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($linkableTickets->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['marker3'] = $marker;
    $props['marker4'] = $marker;
    $props['linkableTicketsRows'] = [];
    foreach ($linkableTickets as $t) {
        $item1 = [];
        $item1['ticket_id'] = $t->ticket_id;
        $item1['selected2'] = (bool) ($typed('ticket_id') == $t->ticket_id);
        $item1['ticket_no'] = $t->ticket_no;
        $item1['title'] = $t->title;
        $props['linkableTicketsRows'][] = $item1;
    }
    $props['showInputModal'] = (bool) (old('_modal') === $marker);
    if ($props['showInputModal']) {
        $props['errorTicketId'] = (bool) ($errors->has('ticket_id'));
        if ($props['errorTicketId']) {
            $message = $errors->first('ticket_id');
            $props['message'] = $message;
        }
    }
}
