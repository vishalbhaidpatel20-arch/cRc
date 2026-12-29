<?php

$workflows = [
    'tickets' => [
        ['Open', 'An agent records the issue against a client contact.', '#1d6fc4'],
        ['In progress', 'The assigned agent investigates and logs each reply.', '#5b4bdb'],
        ['Waiting', 'The agent needs an answer from the client or a colleague.', '#955900'],
        ['Resolved', 'The agent closes the ticket. The conversation stays on file.', '#0b7a4b'],
    ],
    'deals' => [
        ['Qualified', 'The sales team opens a deal for a promising opportunity.', '#1d6fc4'],
        ['Proposal', 'The owner shares an offer and schedules a call.', '#b92a5e'],
        ['Negotiation', 'The team discusses price, timing and terms with the client.', '#955900'],
        ['Won or lost', 'The owner records the outcome and a reason for any loss.', '#0b7a4b'],
    ],
];

$day = [
    ['09:10', 'Support', '“Could you resend my invoice?”', 'Meera calls from Shah Textiles. The agent finds her contact, logs the call and opens a ticket.'],
    ['09:30', 'CRM', '“What would a year cost?”', 'Karan at Patel Logistics is considering an upgrade. The deal owner sends an annual proposal and schedules a call.'],
    ['10:15', 'Support', '“It’s on its way, Meera.”', 'The agent sends a fresh copy and links the reply to Meera’s ticket.'],
    ['11:00', 'CRM', '“Can we pay in two parts?”', 'Karan asks about payment terms. The owner moves the deal to negotiation and books a meeting.'],
    ['11:20', 'Support', '“Got it. Thank you!”', 'Meera confirms the invoice arrived. The agent marks the ticket resolved.'],
];
$props['title'] = 'cRc | Support Desk & CRM Desk';
$props['url'] = url('/');
$props['logo'] = self::data('partials.logo', (['decorative' => true]) + get_defined_vars());
$props['loginUrl'] = route('login');
$props['loginUrl2'] = route('login');
$props['salesRows'] = [];
foreach (['Support', 'Customers', 'Sales'] as $character) {
    $item1 = [];
    $item1['character'] = strtolower($character);
    $item1['character2'] = $character;
    $props['salesRows'][] = $item1;
}
$props['workflowsRows'] = [];
foreach ($workflows as $workflow => $steps) {
    $item1 = [];
    $item1['workflow'] = $workflow;
    $item1['workflow2'] = $workflow;
    $item1['stepsRows'] = [];
    foreach ($steps as [$name, $text, $colour]) {
        $item2 = [];
        $item2['colour'] = $colour;
        $item2['name'] = $name;
        $item2['text'] = $text;
        $item1['stepsRows'][] = $item2;
    }
    $props['workflowsRows'][] = $item1;
}
$props['dayRows'] = [];
foreach ($day as [$time, $desk, $title, $text]) {
    $item1 = [];
    $item1['desk'] = strtolower($desk);
    $item1['time'] = $time;
    $item1['desk2'] = $desk;
    $item1['title'] = $title;
    $item1['text'] = $text;
    $props['dayRows'][] = $item1;
}
$props['loginUrl3'] = route('login');
$props['url2'] = url('/');
$props['svg'] = asset('images/crc-badge.svg');
