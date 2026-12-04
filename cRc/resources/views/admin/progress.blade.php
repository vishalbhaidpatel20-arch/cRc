@extends('layouts.app')
@section('title', 'Team progress')

{{--
  Team progress, kept simple (user's request: "which agent is doing good?"): one compact card per agent, grouped Doing well /
  Needs attention / Not active / No work, each with a coloured badge, one sentence why, and four numbers. "Day" or
  "Last 7 days" (the week shows a fairer picture than a morning with nothing logged yet). The summary cards on top filter
  the groups in the browser (all shown without JavaScript). Data: App\Services\AgentProgress.
--}}
@php
    $groups = [
        'good' => ['Doing well', 'pg-good', '✓', 'Working, nothing late'],
        'attention' => ['Needs attention', 'pg-bad', '!', 'Overdue tickets or unfinished due work'],
        'idle' => ['Not active', 'pg-warn', '…', 'Open tickets, nothing logged'],
        'free' => ['No work assigned', 'pg-free', '–', 'Nothing open'],
    ];
    $byVerdict = $rows->groupBy('verdict');
    // Inside a group: Doing well = most work done first; the others = most overdue (then most open) first; then by name.
    $byVerdict = $byVerdict->map(fn ($g, $v) => $g->sort(fn ($a, $b) => $v === 'good'
        ? [$b->resolved + $b->conversations, $a->agent->full_name] <=> [$a->resolved + $a->conversations, $b->agent->full_name]
        : [$b->overdue_tickets, $b->open, $a->agent->full_name] <=> [$a->overdue_tickets, $a->open, $b->agent->full_name])->values());
    $period = $days === 7 ? $from->format('j M').' – '.$day->format('j M Y') : $day->format('l, j F Y').($isToday ? ' (today)' : '');
    $maxOpen = max(1, (int) $rows->max('open'));
    $initials = fn ($name) => collect(explode(' ', $name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
@endphp

@push('assets')
<style>
    .pg-nav{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
    .pg-nav a.step{display:inline-grid;place-items:center;width:36px;height:36px;border:1px solid #cbd2d9;border-radius:10px;background:#fff;color:#1f2933;text-decoration:none;font-size:1.1rem}
    .pg-nav a.step:hover{border-color:#5B4BDB;color:#5B4BDB}
    .pg-nav a.step.off{opacity:.35;pointer-events:none}
    .pg-nav input[type=date]{width:auto;height:36px;padding:0 .6rem;border:1px solid #cbd2d9;border-radius:10px;background:#fff;font:inherit;font-size:.9rem}
    .pg-tabs{display:inline-flex;padding:3px;border-radius:10px;background:#e9edf7}
    .pg-tabs a{padding:.35rem .8rem;border-radius:8px;color:#3e4c59;font-weight:600;font-size:.86rem;text-decoration:none}
    .pg-tabs a.on{background:#fff;color:#1F1A5C;box-shadow:0 1px 4px #12307a22}
    .pg-period{margin:.15rem 0 0;color:#52606d;font-weight:600;font-size:.9rem}
    .pg-good{--c:#0b7a4b;--bg:#e1f5ea}.pg-bad{--c:#c92a2a;--bg:#fde8e8}.pg-warn{--c:#b26b00;--bg:#fff1d6}.pg-free{--c:#52606d;--bg:#eef0f3}
    /* Summary: one card per group, a click shows only that group (again = all). */
    .pg-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
    .pg-sum{display:flex;align-items:center;gap:.75rem;padding:.7rem .9rem;border:1px solid #eceef5;border-radius:14px;background:#fff;font:inherit;text-align:left;cursor:pointer;position:relative;overflow:hidden;box-shadow:0 1px 3px #1f1a5c0d;transition:transform .15s,box-shadow .15s,border-color .15s}
    .pg-sum::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:var(--c)}
    .pg-sum:hover{transform:translateY(-2px);box-shadow:0 10px 22px -14px #1f1a5c66}
    .pg-sum.on{border-color:var(--c);box-shadow:0 0 0 2px var(--bg)}
    .pg-sum b{flex:0 0 40px;height:40px;border-radius:11px;display:grid;place-items:center;background:var(--bg);color:var(--c);font-size:1.05rem}
    .pg-sum strong{display:block;font-size:1.45rem;line-height:1.1;color:var(--c)}
    .pg-sum span{display:block;font-size:.84rem;font-weight:600;color:#3e4c59}
    .pg-sum small{display:block;font-size:.72rem;color:#7b8794}
    .pg-group{display:flex;align-items:center;gap:.5rem;margin:1.1rem 0 .55rem;font-size:.95rem;color:var(--c)}
    .pg-group small{font-weight:500;color:#7b8794;font-size:.8rem}
    .pg-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(255px,100%),1fr));gap:.7rem}
    .pg-card{position:relative;display:flex;flex-direction:column;gap:.5rem;background:#fff;border:1px solid #eceef5;border-radius:14px;padding:.75rem .85rem;box-shadow:0 1px 3px #1f1a5c0d;transition:transform .15s,box-shadow .15s}
    .pg-card:hover{transform:translateY(-2px);box-shadow:0 12px 26px -16px #1f1a5c55}
    .pg-top{display:flex;align-items:center;gap:.6rem;min-width:0}
    .pg-av{flex:0 0 36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--bg);color:var(--c);font-size:.8rem;font-weight:700;box-shadow:0 0 0 2px #fff,0 0 0 3px var(--bg)}
    .pg-who{min-width:0;flex:1}
    .pg-who a{display:block;font-weight:700;font-size:.93rem;color:#1F1A5C;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .pg-who a:hover{color:#5B4BDB}
    .pg-who small{display:block;font-size:.78rem;color:var(--c);font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .pg-card .pin-btn{position:static;flex:none}
    .pg-nums{display:grid;grid-template-columns:repeat(4,1fr);gap:.3rem;text-align:center}
    .pg-nums div{padding:.3rem 0;border-radius:9px;background:#f6f8fc}
    .pg-nums strong{display:block;font-size:1.02rem;color:#1f2933;line-height:1.2}
    .pg-nums span{font-size:.66rem;color:#7b8794;text-transform:uppercase;letter-spacing:.03em;font-weight:600}
    .pg-nums .late{background:#fdf0f0}
    .pg-nums .late strong{color:#c92a2a}
    .pg-load{display:flex;align-items:center;gap:.5rem;font-size:.72rem;color:#7b8794}
    .pg-load span{flex:none}
    .pg-load i{flex:0 1 auto;min-width:0;height:6px;border-radius:3px;background:#eef0f3;overflow:hidden;display:flex}
    .pg-load em{display:block;height:100%}
    .pg-load em.ok{background:#8b9cf4}.pg-load em.bad{background:#e5484d}
    .pg-plan .pg-bar{height:6px;border-radius:3px;background:#eef0f3;overflow:hidden}
    .pg-plan .pg-bar span{display:block;height:100%;border-radius:3px;background:#2fb37a}
    .pg-plan .pg-bar.low span{background:#d94b4b}.pg-plan .pg-bar.mid span{background:#f0a23b}
    .pg-cap{margin-top:.2rem;font-size:.72rem;color:#7b8794}
    .pg-section[hidden]{display:none}
    @media (max-width:900px){.pg-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endpush

@section('content')
@include('partials.flash')

<div class="dash-hero" data-banner>
    <div>
        <h2>Team progress</h2>
        <p class="pg-period">{{ $period }}</p>
    </div>
    <div class="dash-actions" data-region="progress-nav">
        <form method="GET" class="filters pg-nav" style="margin:0">
            <span class="pg-tabs">
                <a @class(['on' => $days === 1]) href="{{ route('admin.progress', ['date' => $day->format('Y-m-d')]) }}">Day</a>
                <a @class(['on' => $days === 7]) href="{{ route('admin.progress', ['date' => $day->format('Y-m-d'), 'days' => 7]) }}">Last 7 days</a>
            </span>
            @if($days === 7)<input type="hidden" name="days" value="7">@endif
            <a class="step" href="{{ route('admin.progress', array_filter(['date' => $previous, 'days' => $days === 7 ? 7 : null])) }}" title="Earlier" aria-label="Earlier">&lsaquo;</a>
            <input type="date" name="date" value="{{ $day->format('Y-m-d') }}" max="{{ now(\App\Support\UserTime::zone())->format('Y-m-d') }}" aria-label="Day to check">
            <a class="step {{ $next ? '' : 'off' }}" href="{{ $next ? route('admin.progress', array_filter(['date' => $next, 'days' => $days === 7 ? 7 : null])) : '#' }}" title="Later" aria-label="Later">&rsaquo;</a>
            @unless($isToday)<a class="btn outline" href="{{ route('admin.progress', array_filter(['days' => $days === 7 ? 7 : null])) }}">Today</a>@endunless
            <noscript><button class="btn" type="submit">Show</button></noscript>
        </form>
    </div>
</div>

{{-- At a glance: how many agents are in each group; a click shows only that group. --}}
<div class="pg-summary" data-region="progress-cards">
    @foreach($groups as $key => [$label, $cls, $mark, $hint])
        <button type="button" class="pg-sum {{ $cls }}" data-pg-filter="{{ $key }}" aria-pressed="false" title="Show only: {{ $label }}">
            <b aria-hidden="true">{{ $mark }}</b>
            <span><strong>{{ $byVerdict->get($key, collect())->count() }}</strong><span>{{ $label }}</span><small>{{ $hint }}</small></span>
        </button>
    @endforeach
</div>

<div data-region="progress-table">
    @if($rows->isEmpty())
        <div class="panel" style="margin-top:1rem"><p class="muted" style="margin:0">No active agents yet. Create one under Users.</p></div>
    @endif
    @foreach($groups as $key => [$label, $cls, $mark, $hint])
        @continue(! $byVerdict->has($key))
        <section class="pg-section" data-pg-group="{{ $key }}">
            <h3 class="pg-group {{ $cls }}">{{ $label }} ({{ $byVerdict[$key]->count() }}) <small>· {{ $hint }}</small></h3>
            <div class="pg-cards">
                @foreach($byVerdict[$key] as $r)
                    <div class="pg-card {{ $cls }}">
                        <div class="pg-top">
                            <span class="pg-av" aria-hidden="true">{{ $initials($r->agent->full_name) }}</span>
                            <div class="pg-who">
                                <a href="{{ route('admin.users.show', $r->agent->user_id) }}" title="{{ $label }}: {{ $r->reason }}">{{ $r->agent->full_name }}</a>
                                <small>{{ $r->reason }}</small>
                            </div>
                            @include('partials.pin-button', ['type' => 'user', 'id' => $r->agent->user_id])
                        </div>
                        <div class="pg-nums">
                            <div title="Tickets resolved in this period"><strong>{{ $r->resolved }}</strong><span>Resolved</span></div>
                            <div title="Calls, mails and chats logged in this period"><strong>{{ $r->conversations }}</strong><span>Logged</span></div>
                            <div title="Open tickets right now"><strong>{{ $r->open }}</strong><span>Open</span></div>
                            <div @class(['late' => $r->overdue_tickets > 0]) title="Open tickets past their due date right now"><strong>{{ $r->overdue_tickets }}</strong><span>Overdue</span></div>
                        </div>
                        @if($r->planned > 0)
                            <div class="pg-plan" title="Tickets due in this period">
                                <div class="pg-bar {{ $r->plan_percent < 50 ? 'low' : ($r->plan_percent < 100 ? 'mid' : '') }}"><span style="width:{{ $r->plan_percent }}%"></span></div>
                                <div class="pg-cap">Due work: {{ $r->plan_done }} of {{ $r->planned }} done ({{ $r->plan_percent }}%)</div>
                            </div>
                        @elseif($r->open > 0)
                            <div class="pg-load" title="{{ $r->open }} open, {{ $r->overdue_tickets }} of them overdue (bar compared with the busiest agent)">
                                <span>Load</span>
                                <i style="width:{{ max(8, round($r->open / $maxOpen * 100)) }}%"><em class="bad" style="width:{{ round($r->overdue_tickets / $r->open * 100) }}%"></em><em class="ok" style="flex:1"></em></i>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

{{-- The summary cards filter the groups (idempotent: partial.js may re-run this after a swap). --}}
<script>
    (function () {
        if (window.crcProgressFilter) { return; }
        window.crcProgressFilter = true;
        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-pg-filter]') : null;
            if (!btn) { return; }
            var key = btn.getAttribute('data-pg-filter');
            var on = btn.getAttribute('aria-pressed') !== 'true';
            document.querySelectorAll('[data-pg-filter]').forEach(function (b) {
                var me = b === btn && on;
                b.setAttribute('aria-pressed', me ? 'true' : 'false');
                b.classList.toggle('on', me);
            });
            document.querySelectorAll('[data-pg-group]').forEach(function (g) { g.hidden = on && g.getAttribute('data-pg-group') !== key; });
        });
    })();
</script>
@endsection
