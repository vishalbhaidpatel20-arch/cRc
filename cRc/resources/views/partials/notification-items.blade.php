{{-- The bell's dropdown rows. Expects $items (the user's latest notifications of both desks). Also returned by both feeds.
     Support desk rows are blue (mod-support), CRM rows are pink (mod-crm). --}}
@php($visibleTickets = \App\Support\NotificationPresenter::visibleTicketIds($items))
@forelse($items as $n)
    @php($p = \App\Support\Bell::present($n, $visibleTickets))
    <a class="bell-item mod-{{ $p['module'] }} {{ $n->read_at ? '' : 'unread' }}" href="{{ $p['open'] }}">
        <span class="bell-tag mod-{{ $p['module'] }} {{ $p['kind'] }}">{{ $p['module'] === 'crm' ? 'CRM · ' : '' }}{{ $p['tag'] }}</span>
        <span class="bell-text">{{ $p['text'] }}</span>
        @if($p['detail'])<span class="bell-detail">{{ $p['detail'] }}</span>@endif
        <span class="bell-time" title="{{ $n->created_at->format('d M Y H:i') }}">{{ $n->created_at->diffForHumans() }}</span>
    </a>
@empty
    <div class="bell-empty">No notifications yet.</div>
@endforelse
