@extends('layouts.app')
@section('title', 'CRM notifications')

@push('assets')
@include('partials.grid-assets')
@endpush

@section('content')
<div hidden data-no-footer></div>
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
        <h2 style="margin:0">CRM notifications</h2>
        <form method="POST" action="{{ route('crm.notifications.read') }}">
            @csrf
            <button class="btn outline" type="submit">Mark all as read</button>
        </form>
    </div>

<div data-region="results">
    <x-grid-skeleton :total="$notifications->count()" />
    <table class="list" data-grid>
        <tr><th>Status</th><th>Type</th><th data-flex="4">Notification</th><th>When</th></tr>
        @forelse($notifications as $n)
            @php($p = \App\Support\CrmNotifications::present($n))
            <tr id="crm-notification-{{ $n->id }}">
                <td>@if($n->read_at)<span class="pill done">Read</span>@else<span class="pill green">New</span>@endif</td>
                <td><span class="bell-tag mod-crm {{ $p['kind'] }}">{{ $p['tag'] }}</span></td>
                <td><a href="{{ route('crm.notifications.open', $n->id) }}">{{ $p['text'] }}</a>@if($p['detail']) <span class="muted">({{ $p['detail'] }})</span>@endif</td>
                <td class="muted" title="{{ $n->created_at->format('d M Y H:i') }}">{{ $n->created_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No CRM notifications yet.</td></tr>
        @endforelse
    </table>
    {{ $notifications->links('partials.pager') }}
</div>
</div>
@endsection
