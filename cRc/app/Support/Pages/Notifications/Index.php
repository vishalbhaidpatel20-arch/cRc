<?php

use App\Support\NotificationPresenter;

$props['title'] = 'Notifications';
$props['notificationsReadUrl'] = route('notifications.read');
$props['csrf_token'] = csrf_token();
$visibleTickets = NotificationPresenter::visibleTicketIds($notifications);
$props['notificationsRows'] = [];
foreach ($notifications as $n) {
    $item1 = [];
    $p = NotificationPresenter::present($n, isset($visibleTickets[$n->data['ticket_id'] ?? 0]));
    $item1['id'] = $n->id;
    $item1['showReadAt'] = (bool) ($n->read_at);
    if ($item1['showReadAt']) {
    } else {
    }
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'notification', 'id' => $n->id]) + get_defined_vars());
    $item1['kind'] = $p['kind'];
    $item1['tag'] = $p['tag'];
    $item1['notificationsOpenUrl'] = route('notifications.open', $n->id);
    $item1['text'] = $p['text'];
    $item1['showDetail'] = (bool) ($p['detail']);
    if ($item1['showDetail']) {
        $item1['detail'] = $p['detail'];
    }
    $item1['formattedDate'] = $n->created_at->format('d M Y H:i');
    $item1['diffForHumans'] = $n->created_at->diffForHumans();
    $props['notificationsRows'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $notifications]) + get_defined_vars());
