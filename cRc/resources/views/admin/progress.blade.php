@extends('layouts.app')
@section('title', 'Team progress')

@push('assets')
@include('partials.grid-assets')
<style>
    .pg-nav{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
    .pg-nav a.step{display:inline-grid;place-items:center;width:38px;height:38px;border:1px solid #cbd2d9;border-radius:10px;background:#fff;color:#1f2933;text-decoration:none;font-size:1.1rem}
    .pg-nav a.step:hover{border-color:#5B4BDB;color:#5B4BDB}
    .pg-nav a.step.off{opacity:.35;pointer-events:none}
    .pg-nav input[type=date]{padding:.5rem .7rem;border:1px solid #cbd2d9;border-radius:10px;background:#fff;font:inherit}
    .pg-sub{margin:.4rem 0 0;color:#7b8794;font-size:.9rem}
    .pg-plan{min-width:120px}
    .pg-bar{height:8px;border-radius:4px;background:#eef0f3;overflow:hidden}
    .pg-bar span{display:block;height:100%;border-radius:4px;background:#2fb37a}
    .pg-bar.low span{background:#d94b4b}.pg-bar.mid span{background:#f0a23b}
    .pg-cap{margin-top:.3rem;font-size:.8rem;color:#7b8794;white-space:nowrap}
    .pg-reason{display:block;margin-top:.2rem;font-size:.8rem;color:#7b8794}
    .pg-key{display:flex;flex-wrap:wrap;gap:.4rem 1rem;margin:.2rem 0 0;font-size:.82rem;color:#7b8794}
</style>
@endpush

@section('content')
@include('partials.flash')

<div class="dash-hero">
    <div>
        <div class="dash-eyebrow">Daily check</div>
        <h2>Team progress</h2>
        <p class="dash-sub">What each agent planned, finished and logged, and whether it is completed.</p>
    </div>
    <div class="dash-actions" data-region="progress-nav">
        <form method="GET" class="filters pg-nav" style="margin:0">
            <a class="step" href="{{ route('admin.progress', ['date' => $previous]) }}" title="Previous day" aria-label="Previous day">&lsaquo;</a>
            <input type="date" name="date" value="{{ $day->format('Y-m-d') }}" max="{{ now(\App\Support\UserTime::zone())->format('Y-m-d') }}" aria-label="Day to check">
            <a class="step {{ $next ? '' : 'off' }}" href="{{ $next ? route('admin.progress', ['date' => $next]) : '#' }}" title="Next day" aria-label="Next day">&rsaquo;</a>
            @unless($isToday)<a class="btn outline" href="{{ route('admin.progress') }}">Today</a>@endunless
            <noscript><button class="btn" type="submit">Show</button></noscript>
        </form>
    </div>
</div>

<div class="dash-stats" data-region="progress-cards">
    <x-stat icon="check" tone="good" :value="$totals['resolved']" label="Tickets resolved" :hint="$day->format('D j M')" />
    <x-stat icon="chat" tone="info" :value="$totals['conversations']" label="Conversations logged" hint="calls, mails, chats" />
    <x-stat icon="bell" tone="brand" :value="$totals['followups_done']" label="Follow-ups done" hint="promised calls kept" />
    <x-stat icon="ticket" :tone="$totals['planned'] > 0 && $totals['plan_done'] < $totals['planned'] ? 'warn' : 'good'" :value="$totals['plan_done'].' / '.$totals['planned']" label="Planned work done" hint="due that day" />
    <x-stat icon="alert" :tone="$totals['attention'] > 0 ? 'bad' : 'good'" :value="$totals['attention']" label="Need attention" :hint="$totals['attention'] > 0 ? 'overdue or not completed' : 'nobody behind'" />
    <x-stat icon="clock" :tone="$totals['idle'] > 0 ? 'warn' : 'good'" :value="$totals['idle']" label="Idle with open work" :hint="$totals['idle'] > 0 ? 'no activity logged' : 'everyone active'" />
</div>

<div class="panel" style="margin-top:1rem" data-region="progress-table">
    <div class="panel-head">
        <div>
            <h3 class="panel-title">Agents on {{ $day->format('l, j F Y') }}{{ $isToday ? ' (today)' : '' }}</h3>
            <div class="panel-sub">Needs attention first, then idle, then the rest. "Overdue now" and "Open now" are as of this moment.</div>
        </div>
    </div>
    <x-grid-skeleton :total="$rows->count()" :page-size="8" />
    <table class="list" data-grid data-page-size="8">
        <tr><th data-flex="1.6">Agent</th><th data-flex="2">Status</th><th data-flex="1.6" data-nosort>Planned work</th><th>Resolved</th><th>Conversations</th><th>Follow-ups done</th><th>Open now</th><th>Overdue now</th></tr>
        @forelse($rows as $r)
            @php($cls = match($r->verdict) { 'good' => 'st-resolved', 'attention' => 'late', 'idle' => 'st-waiting', default => '' })
            @php($label = match($r->verdict) { 'good' => 'On track', 'attention' => 'Needs attention', 'idle' => 'Idle', default => 'Free' })
            <tr>
                <td><a href="{{ route('tickets.index', ['assigned' => $r->agent->user_id]) }}">{{ $r->agent->full_name }}</a></td>
                <td><span class="pill {{ $cls }}">{{ $label }}</span><span class="pg-reason">{{ $r->reason }}</span></td>
                <td>
                    @if($r->planned > 0)
                        <div class="pg-plan">
                            <div class="pg-bar {{ $r->plan_percent < 50 ? 'low' : ($r->plan_percent < 100 ? 'mid' : '') }}"><span style="width:{{ $r->plan_percent }}%"></span></div>
                            <div class="pg-cap">{{ $r->plan_done }} of {{ $r->planned }} done ({{ $r->plan_percent }}%)</div>
                        </div>
                    @else
                        <span class="muted">Nothing due</span>
                    @endif
                </td>
                <td><strong>{{ $r->resolved }}</strong></td>
                <td>{{ $r->conversations }}</td>
                <td>{{ $r->followups_done }}</td>
                <td>{{ $r->open }}</td>
                <td>@if(($r->overdue_tickets + $r->overdue_followups) > 0)<span class="overdue">{{ $r->overdue_tickets + $r->overdue_followups }}</span>@else<span class="muted">0</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No active agents yet. Create one under Users.</td></tr>
        @endforelse
    </table>
    <p class="pg-key"><span><strong>Planned work</strong> = tickets due that day + follow-ups due that day.</span><span><strong>Overdue now</strong> = open tickets past their due date + pending follow-ups from earlier days.</span></p>
</div>
@endsection
