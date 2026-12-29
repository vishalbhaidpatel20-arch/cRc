<?php

use App\Support\Bell;
use App\Support\NotificationPresenter;

$visibleTickets = NotificationPresenter::visibleTicketIds($items);
$props['itemsRows'] = [];
foreach ($items as $n) {
    $item1 = [];
    $p = Bell::present($n, $visibleTickets);
    $item1['module'] = $p['module'];
    $item1['read_at'] = $n->read_at ? '' : 'unread';
    $item1['open'] = $p['open'];
    $item1['module2'] = $p['module'];
    $item1['kind'] = $p['kind'];
    $item1['module3'] = $p['module'] === 'crm' ? 'CRM · ' : '';
    $item1['tag'] = $p['tag'];
    $item1['text'] = $p['text'];
    $item1['showDetail'] = (bool) ($p['detail']);
    if ($item1['showDetail']) {
        $item1['detail'] = $p['detail'];
    }
    $item1['formattedDate'] = $n->created_at->format('d M Y H:i');
    $item1['diffForHumans'] = $n->created_at->diffForHumans();
    $props['itemsRows'][] = $item1;
}
