@extends('layouts.app')
@section('title', 'Calendar')

@php($sk = $selected->format('Y-m-d'))
@php($ym = $month->format('Y-m'))
@php($now = now())
@php($blank = new \App\Models\CalendarEvent)

@push('assets')
@include('partials.calendar-styles')
@endpush

@section('content')
@include('partials.flash')

<div class="dash-hero" data-server-tz="{{ $tz }}">
    <div>
        <div class="dash-eyebrow">Plan your work</div>
        <h2>Calendar</h2>
    </div>
    <div class="dash-actions">
        <a class="btn" id="new-event-link" data-modal="event-modal" href="{{ route('calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]) }}">+ Plan something</a>
    </div>
</div>

<div class="dash-stats" data-region="cal-stats">
    <x-stat icon="alert" :tone="$overdueTotal > 0 ? 'bad' : 'good'" :value="$overdueTotal" label="Overdue tickets" :hint="$overdueTotal > 0 ? 'need attention now' : 'nothing late'" :href="route('tickets.index', ['overdue' => 1])" />
    <x-stat icon="clock" :tone="$dueTodayCount > 0 ? 'warn' : 'good'" :value="$dueTodayCount" label="Due later today" hint="tickets" :href="route('calendar.index', ['month' => $today->format('Y-m'), 'day' => $today->format('Y-m-d')])" />
    <x-stat icon="check" tone="brand" :value="$plansToday" label="Your plans today" hint="still to do" :href="route('calendar.index', ['month' => $today->format('Y-m'), 'day' => $today->format('Y-m-d')])" />
</div>

<div class="dash-grid">
    <div class="panel" data-region="cal-main">
        <div class="cal-nav">
            <h3>{{ $month->format('F Y') }}</h3>
            <div class="cal-nav-btns">
                <a class="btn outline" href="{{ route('calendar.index', ['month' => $month->subMonth()->format('Y-m')]) }}" aria-label="Previous month">&lsaquo;</a>
                <a class="btn outline" href="{{ route('calendar.index') }}">Today</a>
                <a class="btn outline" href="{{ route('calendar.index', ['month' => $month->addMonth()->format('Y-m')]) }}" aria-label="Next month">&rsaquo;</a>
            </div>
        </div>
        <div class="cal-legend">
            <span><i style="background:#f4b3b3"></i>Overdue ticket</span>
            <span><i style="background:#f7d58f"></i>Ticket due</span>
            <span><i style="background:#b9d3ff"></i>Support plan</span>
            <span><i style="background:#ffc2da"></i>CRM plan</span>
        </div>

        <div class="cal-grid">
            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)<div class="cal-dow">{{ $dow }}</div>@endforeach

            @for($d = $gridStart; $d->lte($gridEnd); $d = $d->addDay())
                @php($key = $d->format('Y-m-d'))
                @php($dayTickets = $tickets[$key] ?? collect())
                @php($chips = collect())
                @foreach($dayTickets->filter(fn ($t) => $t->due_at->lt($now)) as $t)@php($chips->push(['overdue', $t->ticket_no.' '.$t->title]))@endforeach
                @foreach(($events[$key] ?? collect()) as $e)@php($chips->push([$e->isDone() ? 'done' : 'plan mod-'.$e->module, ($e->all_day ? '' : \App\Support\UserTime::local($e->start_at, $tz)->format('H:i').' ').$e->title]))@endforeach
                @foreach($dayTickets->filter(fn ($t) => $t->due_at->gte($now)) as $t)@php($chips->push(['due', $t->ticket_no.' '.$t->title]))@endforeach
                <a class="cal-day {{ $d->isSameMonth($month) ? '' : 'out' }} {{ $d->isSameDay($today) ? 'today' : '' }} {{ $key === $sk ? 'selected' : '' }}"
                   href="{{ route('calendar.index', ['month' => $ym, 'day' => $key]) }}" title="{{ $d->format('l, j F Y') }}">
                    <span class="cal-num">{{ $d->day }}</span>
                    @foreach($chips->take(3) as [$cls, $text])<span class="cal-chip {{ $cls }}">{{ $text }}</span>@endforeach
                    @if($chips->count() > 3)<span class="cal-more">+{{ $chips->count() - 3 }} more</span>@endif
                </a>
            @endfor
        </div>
    </div>

    <div class="dash-side">
        <div class="panel" data-region="cal-agenda">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">{{ $selected->isSameDay($today) ? 'Today' : $selected->format('l') }}, {{ $selected->format('j F') }}</h3>
                    <div class="panel-sub">Your day at a glance</div>
                </div>
                <a class="btn outline" style="padding:.3rem .7rem;font-size:.82rem" data-modal="event-modal" href="{{ route('calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]) }}">+ Plan</a>
            </div>

            @php($dayEvents = ($events[$sk] ?? collect())->sortBy([fn ($a, $b) => (int) $b->all_day <=> (int) $a->all_day, fn ($a, $b) => $a->start_at <=> $b->start_at]))
            @php($dayDue = $tickets[$sk] ?? collect())

            @foreach($dayEvents as $e)
                @php($local = \App\Support\UserTime::local($e->start_at, $tz))
                <div class="ag-item">
                    <div class="ag-time">{{ $e->all_day ? 'All day' : $local->format('H:i') }}</div>
                    <div>
                        <div class="ag-title {{ $e->isDone() ? 'done' : '' }}"><span class="kind plan mod-{{ $e->module }}">{{ $e->isCrm() ? 'CRM plan' : 'Plan' }}</span>{{ $e->title }}</div>
                        @if($e->notes)<div class="ag-meta" style="white-space:pre-wrap">{{ $e->notes }}</div>@endif
                        <div class="ag-meta">{{ \App\Models\CalendarEvent::reminderLabel($e->remind_minutes) }}@if($e->reminded_at && $e->remind_minutes !== null && ! $e->isDone()) &middot; reminder sent @endif</div>
                    </div>
                    <div class="ag-acts">
                        <form method="POST" action="{{ route('calendar.events.done', $e) }}">@csrf @method('PATCH')<button class="btn outline" type="submit">{{ $e->isDone() ? 'Reopen' : 'Done' }}</button></form>
                        <a class="btn outline" data-modal="event-edit-{{ $e->event_id }}" href="{{ route('calendar.index', ['month' => $ym, 'day' => $sk]) }}">Edit</a>
                        <form method="POST" action="{{ route('calendar.events.destroy', $e) }}">@csrf @method('DELETE')<button class="btn outline" type="submit">Delete</button></form>
                    </div>
                </div>
            @endforeach

            @foreach($dayDue as $t)
                @php($late = $t->due_at->lt($now))
                <div class="ag-item">
                    <div class="ag-time">{{ $t->due_at->format('H:i') }}</div>
                    <div>
                        <div class="ag-title"><span class="kind {{ $late ? 'overdue' : 'due' }}">{{ $late ? 'Overdue' : 'Due' }}</span><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a> {{ $t->title }}</div>
                        <div class="ag-meta">{{ $t->company->name }} &middot; <span class="tag {{ $t->priority }}">{{ $t->priority }}</span></div>
                    </div>
                </div>
            @endforeach

            @if($dayEvents->isEmpty() && $dayDue->isEmpty())
                <p class="muted" style="margin:.9rem 0 0">Nothing on this day. Use <strong>+ Plan</strong> to schedule something.</p>
            @endif

            @foreach($dayEvents as $e)
                <x-modal :id="'event-edit-'.$e->event_id" :marker="'event-edit-'.$e->event_id" title="Edit plan" :action="route('calendar.events.update', $e)" method="PUT" submit="Save changes">
                    @include('calendar._fields', ['event' => $e, 'tz' => $tz, 'day' => $sk, 'reminders' => $reminders, 'scope' => 'event-edit-'.$e->event_id])
                </x-modal>
            @endforeach
        </div>

        <div class="panel" data-region="cal-overdue">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Overdue now</h3>
                    <div class="panel-sub">Tickets past their due date</div>
                </div>
                @if($overdueTotal > 0)<span class="count-chip warn">{{ $overdueTotal }}</span>@endif
            </div>
            @forelse($overdue as $t)
                <a class="od-row" href="{{ route('tickets.show', $t) }}">
                    <span style="min-width:0">
                        <strong>{{ $t->ticket_no }}</strong> {{ $t->title }}
                        <span class="muted" style="display:block;font-size:.8rem">{{ $t->company->name }}</span>
                    </span>
                    <span class="overdue" style="white-space:nowrap;font-size:.8rem">{{ $t->due_at->diffForHumans(null, true) }} late</span>
                </a>
            @empty
                <p class="muted" style="margin:.9rem 0 0">No overdue tickets. Nice work.</p>
            @endforelse
            @if($overdueTotal > $overdue->count())
                <p style="margin:.8rem 0 0"><a href="{{ route('tickets.index', ['overdue' => 1]) }}">See all {{ $overdueTotal }} overdue tickets</a></p>
            @endif
        </div>
    </div>
</div>

<x-modal id="event-modal" marker="event-new" title="Plan something" :action="route('calendar.events.store')" submit="Add to calendar"
         note="Your plans are private to you. A reminder pops up in the Support or CRM bell (as chosen in For) at the time you choose." :open="request()->boolean('new')">
    @include('calendar._fields', ['event' => $blank, 'tz' => $tz, 'day' => $sk, 'reminders' => $reminders, 'scope' => 'event-new'])
</x-modal>
@endsection
