{{--
  Header bell: unread count, dropdown with the latest notifications, "Mark all as read" and a link to the full list.
  Server-rendered here; public/js/notifications.js keeps it current (polls the feed) and opens/closes the panel.
  Without JavaScript the bell is a plain link to the list.
  One bell for both desks (App\Support\Bell): Support items blue, CRM items pink. On CRM pages ($crmBell) its feed and links are the CRM's routes.
--}}
@php
    $crmBell = $crmBell ?? false;
    $bellUser = auth()->user();
    $bellUnread = \App\Support\Bell::unread($bellUser);
    $bellRoutes = $crmBell
        ? ['feed' => 'crm.notifications.feed', 'read' => 'crm.notifications.read', 'index' => 'crm.notifications.index']
        : ['feed' => 'notifications.feed', 'read' => 'notifications.read', 'index' => 'notifications.index'];
@endphp
<div class="bell" data-bell data-module="{{ $crmBell ? 'crm' : 'support' }}" data-feed-url="{{ route($bellRoutes['feed']) }}" data-read-url="{{ route($bellRoutes['read'], ['all' => 1]) }}">
    <a class="bell-btn" href="{{ route($bellRoutes['index']) }}" role="button" aria-label="Notifications" aria-haspopup="true" aria-expanded="false" data-bell-toggle>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        <span class="bell-count" data-bell-count @if($bellUnread === 0) hidden @endif>{{ $bellUnread > 99 ? '99+' : $bellUnread }}</span>
    </a>
    <div class="bell-panel" data-bell-panel hidden>
        <div class="bell-head">
            <strong>Notifications</strong>
            <button type="button" class="bell-link" data-bell-mark-read>Mark all as read</button>
        </div>
        <div class="bell-list" data-bell-list>
            @include('partials.notification-items', ['items' => \App\Support\Bell::latest($bellUser)])
        </div>
        <a class="bell-foot" href="{{ route($bellRoutes['index']) }}">See all {{ $crmBell ? 'CRM' : 'Support' }} notifications</a>
        <a class="bell-foot" href="{{ route($crmBell ? 'notifications.index' : 'crm.notifications.index') }}">See all {{ $crmBell ? 'Support' : 'CRM' }} notifications</a>
    </div>
</div>
<a class="bell-toast" data-bell-toast href="{{ route($bellRoutes['index']) }}" role="status" aria-live="polite" hidden></a>
