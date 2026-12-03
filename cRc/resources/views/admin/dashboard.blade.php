@extends('layouts.app')
@section('title', 'Admin dashboard')

@php $colors = ['critical' => '#d94b4b', 'high' => '#f0a23b', 'medium' => '#5b8def', 'low' => '#b5bcc6']; @endphp
@php $statusColors = ['open' => '#5B4BDB', 'in_progress' => '#2b9fd8', 'waiting' => '#f0a23b']; @endphp

@push('assets')
@include('partials.grid-assets')
<style>
    /* Support dashboard: every ticket status (donut + tiles) and the team's day (Team progress in short). */
    .sup-row{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:.75rem;margin-top:.75rem}
    .st-wrap{display:flex;align-items:center;gap:1rem;margin-top:.6rem}
    .st-donut{position:relative;flex:0 0 100px;height:100px;border-radius:50%;background:var(--ring);display:grid;place-items:center;transition:transform .2s}
    .st-donut:hover{transform:scale(1.03)}
    .st-donut::after{content:"";position:absolute;inset:12px;border-radius:50%;background:#fff;box-shadow:inset 0 2px 6px #1f1a5c14}
    .st-donut div{position:relative;z-index:1;text-align:center;line-height:1.1}
    .st-donut strong{display:block;font-size:1.3rem;color:#1F1A5C}
    .st-donut span{font-size:.72rem;color:#7b8794;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
    .st-tiles{flex:1;min-width:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem}
    .st-tile{position:relative;display:flex;align-items:center;gap:.7rem;padding:.45rem .65rem;border-radius:12px;background:#fff;border:1px solid #eceef5;color:inherit;text-decoration:none;transition:border-color .15s,transform .15s,box-shadow .15s}
    .st-tile:hover{border-color:var(--c);transform:translateY(-2px);box-shadow:0 10px 20px -12px var(--c)}
    .st-ic{flex:0 0 32px;height:32px;border-radius:9px;display:grid;place-items:center;background:var(--bg);color:var(--c)}
    .st-tx{flex:1;min-width:0}
    .st-tx b{display:flex;justify-content:space-between;align-items:baseline;font-size:1.1rem;color:#1f2933;line-height:1.1}
    .st-tx b small{font-size:.74rem;font-weight:600;color:var(--c)}
    .st-tx span{display:block;font-size:.8rem;font-weight:600;color:#52606d}
    .st-tx i{display:block;height:4px;margin-top:.35rem;border-radius:2px;background:#eef0f3;overflow:hidden}
    .st-tx i em{display:block;height:100%;border-radius:2px;background:var(--c)}
    .team-chips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem;margin-top:.6rem}
    .team-chip{display:flex;align-items:center;gap:.55rem;padding:.4rem .6rem;border-radius:10px;background:var(--bg);color:var(--c);font-size:.82rem;font-weight:600;text-decoration:none;transition:transform .15s}
    .team-chip:hover{transform:translateY(-1px)}
    .team-chip b{font-size:1.1rem;min-width:1.3rem;line-height:1}
    .team-late{margin:.8rem 0 0;padding:0;list-style:none;font-size:.84rem}
    .team-late li{display:flex;align-items:center;gap:.55rem;padding:.4rem 0;border-top:1px solid #f0f2f6}
    .team-late .av{flex:0 0 28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#fde8e8;color:#c92a2a;font-size:.72rem;font-weight:700}
    .team-late a{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
    .team-late span{color:#c92a2a;white-space:nowrap;font-size:.78rem}
    .team-ok{margin:.8rem 0 0;padding:.55rem .7rem;border-radius:10px;background:#f2fbf6;color:#0b7a4b;font-size:.84rem;font-weight:600}
    @media (max-width:1100px){.sup-row{grid-template-columns:1fr}}
    @media (max-width:640px){.st-wrap{flex-direction:column;align-items:stretch}.st-donut{align-self:center}}
    @media (max-width:420px){.st-tiles{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
@include('partials.flash')

<div class="dash-hero" data-banner>
    <div>
        <div class="dash-eyebrow" data-greeting>Dashboard</div>
        <script>(function (el) { var h = new Date().getHours(); el.textContent = (h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening') + ' · ' + new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }); })(document.currentScript.previousElementSibling);</script>
        <h2>{{ \Illuminate\Support\Str::of(auth()->user()->full_name)->before(' ') }}'s dashboard</h2>
        <p class="dash-sub">Welcome, {{ auth()->user()->full_name }}. Assign the queue and keep the team's load balanced.</p>
    </div>
    <div class="dash-actions">
        <a class="btn" href="{{ route('tickets.index') }}">All tickets</a>
        <a class="btn outline" href="{{ route('admin.progress') }}">Team progress</a>
        <a class="btn outline" href="{{ route('admin.users.index') }}">Users</a>
        <a class="btn outline" href="{{ route('templates.index') }}">Templates</a>
        <a class="btn outline" href="{{ route('admin.modules.index') }}">Modules</a>
    </div>
</div>

<div class="dash-stats" data-region="cards">
    <x-stat icon="ticket" tone="brand" :value="$cards['open']" label="Open tickets" hint="not yet resolved" :href="route('tickets.index')" />
    <x-stat icon="inbox" :tone="$cards['unassigned'] > 0 ? 'warn' : 'good'" :value="$cards['unassigned']" label="Unassigned" :hint="$cards['unassigned'] > 0 ? 'need an owner' : 'all have an owner'" :href="route('tickets.index', ['assigned' => 'unassigned'])" />
    <x-stat icon="alert" :tone="$cards['critical'] > 0 ? 'bad' : 'good'" :value="$cards['critical']" label="Critical open" hint="highest priority" :href="route('tickets.index', ['priority' => 'critical'])" />
    <x-stat icon="clock" :tone="$cards['overdue'] > 0 ? 'bad' : 'good'" :value="$cards['overdue']" label="Overdue" hint="past the due date" :href="route('tickets.index', ['overdue' => 1])" />
    <x-stat icon="chat" tone="info" :value="$cards['conversations_today']" label="Conversations today" hint="logged by the team" :href="route('interactions.index', ['from' => today()->toDateString()])" />
</div>

{{-- Support at a glance: every status (resolved too) and how the team is doing today. --}}
<div class="sup-row">
    <div class="panel" data-region="status-tiles">
        @php
            $stInfo = [
                'open' => ['#5B4BDB', '#ece9ff', '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>'],
                'in_progress' => ['#1d6fc4', '#e1efff', '<path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/>'],
                'waiting' => ['#c27c0e', '#fff1d6', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                'resolved' => ['#0b7a4b', '#e1f5ea', '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'],
            ];
            $stTotal = max(1, (int) $statusCounts->sum());
            $stAt = 0;
            $stStops = [];
            foreach ($stInfo as $st => [$c]) {
                $share = (int) ($statusCounts[$st] ?? 0) / $stTotal * 100;
                $stStops[] = $c.' '.round($stAt, 2).'% '.round($stAt + $share, 2).'%';
                $stAt += $share;
            }
            $stRing = $statusCounts->sum() > 0 ? 'conic-gradient('.implode(',', $stStops).')' : '#eef0f3';
        @endphp
        <div class="panel-head">
            <div>
                <h3 class="panel-title">Tickets by status</h3>
                <div class="panel-sub">{{ $statusCounts->sum() }} tickets in total</div>
            </div>
            <a href="{{ route('tickets.index', ['status' => 'all']) }}" style="font-size:.85rem">View all</a>
        </div>
        <div class="st-wrap">
            <a class="st-donut" style="--ring:{{ $stRing }}" href="{{ route('tickets.index', ['status' => 'all']) }}" title="All tickets" aria-label="All tickets">
                <div><strong>{{ $statusCounts->sum() }}</strong><span>tickets</span></div>
            </a>
            <div class="st-tiles">
                @foreach($stInfo as $st => [$c, $bg, $icon])
                    @php $n = (int) ($statusCounts[$st] ?? 0); @endphp
                    <a class="st-tile" style="--c:{{ $c }};--bg:{{ $bg }}" href="{{ route('tickets.index', ['status' => $st]) }}">
                        <span class="st-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                        <span class="st-tx">
                            <b>{{ $n }} <small>{{ round($n / $stTotal * 100) }}%</small></b>
                            <span>{{ \App\Models\Ticket::statusLabel($st) }}</span>
                            <i><em style="width:{{ round($n / $stTotal * 100) }}%"></em></i>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="panel" data-region="team">
        <div class="panel-head">
            <div>
                <h3 class="panel-title">Team today</h3>
                <div class="panel-sub">Who is doing well</div>
            </div>
            <a href="{{ route('admin.progress') }}" style="font-size:.85rem">Team progress</a>
        </div>
        <div class="team-chips">
            @foreach(['good' => ['Doing well', '#0b7a4b', '#e1f5ea'], 'attention' => ['Need attention', '#c92a2a', '#fde8e8'], 'idle' => ['Not active', '#b26b00', '#fff1d6'], 'free' => ['No work', '#52606d', '#eef0f3']] as $v => [$label, $c, $bg])
                <a class="team-chip" style="--c:{{ $c }};--bg:{{ $bg }}" href="{{ route('admin.progress') }}"><b>{{ (int) ($team[$v] ?? 0) }}</b>{{ $label }}</a>
            @endforeach
        </div>
        @if($teamAttention->isNotEmpty())
            <ul class="team-late">
                @foreach($teamAttention as $r)
                    <li><span class="av">{{ \Illuminate\Support\Str::of($r->agent->full_name)->explode(' ')->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span><a href="{{ route('admin.users.show', $r->agent->user_id) }}">{{ $r->agent->full_name }}</a><span>{{ $r->reason }}</span></li>
                @endforeach
            </ul>
        @else
            <p class="team-ok">Nobody needs attention right now.</p>
        @endif
    </div>
</div>

<div class="dash-grid">
    <div class="panel" data-region="queue">
        @error('assigned_to')<div class="error" style="margin-bottom:.6rem">{{ $message }}</div>@enderror
        <div class="panel-head">
            <div>
                <h3 class="panel-title">Unassigned queue</h3>
                <div class="panel-sub">Most urgent first, then oldest</div>
            </div>
            <span class="count-chip {{ $queueTotal > 0 ? 'warn' : 'good' }}">{{ $queueTotal }} {{ \Illuminate\Support\Str::plural('ticket', $queueTotal) }} waiting</span>
        </div>
        <x-grid-skeleton :total="$queue->count()" :page-size="5" />
        <table class="list" data-grid data-page-size="5">
            <tr><th>Ticket</th><th data-flex="2.6">Title</th><th>Priority</th><th>Due</th><th data-nosort data-flex="3.2">Assign</th></tr>
            @forelse($queue as $t)
                <tr>
                    <td style="white-space:nowrap"><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a> @include('partials.pin-button', ['type' => 'ticket', 'id' => $t->ticket_id])</td>
                    <td><span class="one-line">{{ $t->title }}</span><div class="muted one-line" style="font-size:.85rem">{{ $t->company->name }} &middot; {{ $t->contact->full_name }}</div></td>
                    <td><span class="tag {{ $t->priority }}">{{ $t->priority }}</span></td>
                    <td class="{{ $t->isOverdue() ? 'overdue' : 'muted' }}" style="white-space:nowrap">{{ $t->due_at ? 'Due '.$t->due_at->format('j M') : $t->created_at->diffForHumans(null, true) }}</td>
                    <td style="text-align:right">
                        <form method="POST" action="{{ route('tickets.assign', $t) }}" style="display:flex;gap:.4rem;justify-content:flex-end">
                            @csrf
                            <input type="hidden" name="from" value="dashboard">
                            <select name="assigned_to" required aria-label="Assign {{ $t->ticket_no }} to" style="padding:.35rem;border:1px solid #cbd2d9;border-radius:6px;min-width:0;flex:1 1 150px;max-width:220px">
                                <option value="">Assign to...</option>
                                @foreach($assignable as $a)
                                    <option value="{{ $a->user_id }}">{{ $a->full_name }} ({{ $a->open_total }} open)</option>
                                @endforeach
                            </select>
                            <button class="btn outline" type="submit">Assign</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td class="muted">The queue is empty. Every open ticket has an owner.</td></tr>
            @endforelse
        </table>
        @if($queueTotal > $queue->count())
            <p style="margin:.8rem 0 0"><a href="{{ route('tickets.index', ['assigned' => 'unassigned']) }}">See all {{ $queueTotal }} unassigned tickets</a></p>
        @endif
    </div>

    <div class="dash-side">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Open tickets by priority</h3>
                    <div class="panel-sub">{{ $cards['open'] }} open in total</div>
                </div>
            </div>
            @include('partials.dash-bars', ['empty' => 'No open tickets right now.', 'rows' => collect($colors)->map(fn ($c, $p) => [
                'label' => ucfirst($p), 'value' => (int) ($byPriority[$p] ?? 0), 'color' => $c, 'href' => route('tickets.index', ['priority' => $p]),
            ])->values()->all()])
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Open tickets by status</h3>
                    <div class="panel-sub">Where the work is right now</div>
                </div>
            </div>
            @include('partials.dash-bars', ['empty' => 'No open tickets right now.', 'rows' => collect($statusColors)->map(fn ($c, $s) => [
                'label' => ucfirst(str_replace('_', ' ', $s)), 'value' => (int) ($byStatus[$s] ?? 0), 'color' => $c, 'href' => route('tickets.index', ['status' => $s]),
            ])->values()->all()])
        </div>
    </div>
</div>

{{-- Full width, one under the other: side by side, the narrow conversation list grew far taller than the workload table
     and left a large blank beside it. --}}
<div class="dash-col" style="margin-top:1rem">
    <div class="panel" data-region="workload">
        <div class="panel-head">
            <div>
                <h3 class="panel-title">Workload per agent</h3>
                <div class="panel-sub">Open tickets by priority, busiest first</div>
            </div>
            <span class="legend">
                @foreach($colors as $p => $c)<span class="legend-dot" style="background:{{ $c }}"></span> {{ $p }}@endforeach
            </span>
        </div>
        <x-grid-skeleton :total="$workload->count()" :page-size="8" />
        <table class="list" data-grid data-page-size="8">
            <tr><th>Agent</th><th data-flex="3" data-nosort>Open tickets by priority</th><th>Total</th><th>Overdue</th><th></th></tr>
            @forelse($workload as $a)
                <tr>
                    <td>{{ $a->full_name }} @unless($a->is_active)<span class="pill late">Deactivated</span>@endunless @include('partials.pin-button', ['type' => 'user', 'id' => $a->user_id])</td>
                    <td>
                        @if($a->open_total > 0)
                            <div class="bar" style="width:{{ round($a->open_total / $maxOpen * 100) }}%" title="{{ $a->critical }} critical, {{ $a->high }} high, {{ $a->medium }} medium, {{ $a->low }} low">
                                @foreach($colors as $p => $c)@if($a->{$p} > 0)<span style="flex:{{ $a->{$p} }};background:{{ $c }}"></span>@endif @endforeach
                            </div>
                        @else
                            <span class="muted">No open tickets</span>
                        @endif
                    </td>
                    <td><strong>{{ $a->open_total }}</strong></td>
                    <td class="{{ $a->overdue > 0 ? 'overdue' : 'muted' }}">{{ $a->overdue }}</td>
                    <td style="text-align:right"><a href="{{ route('tickets.index', ['assigned' => $a->user_id]) }}">View tickets</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No agents yet. Create one under Users.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h3 class="panel-title">Recent conversations</h3>
                <div class="panel-sub">The latest five across the team</div>
            </div>
            <a href="{{ route('interactions.index') }}" style="font-size:.85rem">View all</a>
        </div>
        <div class="hist-grid">
            @include('partials.conversation-list', ['interactions' => $recent, 'showContact' => true, 'showTicket' => true])
        </div>
    </div>
</div>

@endsection
