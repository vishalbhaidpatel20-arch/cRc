<?php

use App\Support\CrmNotifications;

$props['title'] = 'CRM notifications';
$props['crmNotificationsReadUrl'] = route('crm.notifications.read');
$props['csrf_token'] = csrf_token();
$props['notificationsRows'] = [];
foreach ($notifications as $n) {
    $item1 = [];
    $p = CrmNotifications::present($n);
    $item1['id'] = $n->id;
    $item1['showReadAt'] = (bool) ($n->read_at);
    if ($item1['showReadAt']) {
    } else {
    }
    $item1['kind'] = $p['kind'];
    $item1['tag'] = $p['tag'];
    $item1['crmNotificationsOpenUrl'] = route('crm.notifications.open', $n->id);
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
