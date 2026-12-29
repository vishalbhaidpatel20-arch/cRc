<?php

use App\Support\Bell;

$crmBell = $crmBell ?? false;
$bellUser = auth()->user();
$bellUnread = Bell::unread($bellUser);
$bellRoutes = $crmBell
    ? ['feed' => 'crm.notifications.feed', 'read' => 'crm.notifications.read', 'index' => 'crm.notifications.index']
    : ['feed' => 'notifications.feed', 'read' => 'notifications.read', 'index' => 'notifications.index'];
$props['crmBell'] = $crmBell ? 'crm' : 'support';
$props['feed'] = route($bellRoutes['feed']);
$props['all'] = route($bellRoutes['read'], ['all' => 1]);
$props['index'] = route($bellRoutes['index']);
$props['bellUnread'] = ($bellUnread === 0) ? 'hidden' : null;
$props['bellUnread2'] = $bellUnread > 99 ? '99+' : $bellUnread;
$props['notificationItems'] = self::data('partials.notification-items', (['items' => Bell::latest($bellUser)]) + get_defined_vars());
$props['index2'] = route($bellRoutes['index']);
$props['crmBell2'] = $crmBell ? 'CRM' : 'Support';
$props['crmBell3'] = route($crmBell ? 'notifications.index' : 'crm.notifications.index');
$props['crmBell4'] = $crmBell ? 'Support' : 'CRM';
$props['index3'] = route($bellRoutes['index']);
