{{-- The CRM bell's dropdown rows. Expects $items (the user's latest CRM notifications). Also returned by the CRM feed. --}}
@forelse($items as $n)
    @php($p = \App\Support\CrmNotifications::present($n))
    <a class="bell-item {{ $n->read_at ? '' : 'unread' }}" href="{{ route('crm.notifications.open', $n->id) }}">
        <span class="bell-tag {{ $p['kind'] }}">{{ $p['tag'] }}</span>
        <span class="bell-text">{{ $p['text'] }}</span>
        @if($p['detail'])<span class="bell-detail">{{ $p['detail'] }}</span>@endif
        <span class="bell-time" title="{{ $n->created_at->format('d M Y H:i') }}">{{ $n->created_at->diffForHumans() }}</span>
    </a>
@empty
    <div class="bell-empty">No CRM notifications yet.</div>
@endforelse
