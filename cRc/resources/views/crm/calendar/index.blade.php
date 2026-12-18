@extends('layouts.app')
@section('title', 'CRM calendar')
@php
    $sk = $selected->format('Y-m-d');
    $ym = $month->format('Y-m');
    $dayItems = $items[$sk] ?? collect();
    $query = fn (array $extra) => array_filter($extra + ['user_id' => $whose !== auth()->id() ? $whose : null]);
@endphp

@push('assets')
@include('partials.calendar-styles')
@endpush
@include('crm._styles')

@section('content')
@include('partials.flash')

<div class="dash-hero">
    <div>
        <div class="dash-eyebrow">CRM Desk</div>
        <h2>CRM calendar</h2>
    </div>
    <div class="dash-actions">
        <a class="btn outline" href="{{ route('crm.tasks.index') }}">Tasks</a>
        <a class="btn outline" href="{{ route('crm.meetings.index') }}">Meetings</a>
        <a class="btn outline" href="{{ route('crm.calls.index') }}">Calls</a>
        <a class="btn" id="new-plan-link" data-modal="crm-plan-modal" href="{{ route('crm.calendar.index', ['month' => $ym, 'day' => $sk, 'new' => 1]) }}">+ Plan something</a>
    </div>
</div>

<div class="dash-grid">
    <div class="panel" data-region="cal-main">
        <div class="cal-nav">
            <h3>{{ $month->format('F Y') }}</h3>
            <div class="cal-nav-btns">
                <a class="btn outline" href="{{ route('crm.calendar.index', $query(['month' => $month->subMonth()->format('Y-m')])) }}" aria-label="Previous month">&lsaquo;</a>
                <a class="btn outline" href="{{ route('crm.calendar.index', $query([])) }}">Today</a>
                <a class="btn outline" href="{{ route('crm.calendar.index', $query(['month' => $month->addMonth()->format('Y-m')])) }}" aria-label="Next month">&rsaquo;</a>
            </div>
        </div>
        @if($formOwners->isNotEmpty())
            <form method="GET" class="filters" style="margin-bottom:.6rem">
                <input type="hidden" name="month" value="{{ $ym }}">
                <select name="user_id" aria-label="Whose calendar">
                    @foreach($formOwners as $o)<option value="{{ $o->user_id }}" @selected($whose === $o->user_id)>{{ $o->full_name }}</option>@endforeach
                </select>
                <noscript><button class="btn" type="submit">Show</button></noscript>
            </form>
        @endif
        <div class="cal-legend"><span><i style="background:#e8e4ff"></i>Planned</span><span><i style="background:#fde8e8"></i>Overdue</span><span><i style="background:#eef0f3"></i>Done</span><span><i style="background:#ffc2da"></i>Your CRM plan</span></div>
        <div class="cal-grid">
            @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)<div class="cal-dow">{{ $dow }}</div>@endforeach
            @for($d = $gridStart; $d->lte($gridEnd); $d = $d->addDay())
                @php
                    $key = $d->format('Y-m-d');
                    $list = $items[$key] ?? collect();
                    $dayPlans = $plans[$key] ?? collect();
                @endphp
                <a href="{{ route('crm.calendar.index', $query(['month' => $ym, 'day' => $key])) }}" @class(['cal-day', 'out' => ! $d->isSameMonth($month), 'today' => $d->equalTo($today), 'selected' => $key === $sk])>
                    <span class="cal-num">{{ $d->day }}</span>
                    @foreach($list->take(3) as $a)
                        <span class="cal-chip {{ $a->status === 'done' ? 'done' : ($a->isOverdue() ? 'overdue' : 'plan') }}">{{ ucfirst($a->kind) }}: {{ $a->title }}</span>
                    @endforeach
                    @foreach($dayPlans->take(max(0, 3 - $list->count())) as $e)
                        <span class="cal-chip plan mod-crm">{{ $e->all_day ? '' : \App\Support\UserTime::local($e->start_at, $tz)->format('H:i').' ' }}{{ $e->title }}</span>
                    @endforeach
                    @if($list->count() + $dayPlans->count() > 3)<span class="cal-more">+{{ $list->count() + $dayPlans->count() - 3 }} more</span>@endif
                </a>
            @endfor
        </div>
    </div>

    <div class="panel" data-region="cal-day">
        <h3 style="margin-top:0">{{ $selected->format('l, d M Y') }}</h3>
        @forelse($dayItems as $a)
            <div class="ag-item">
                <div class="ag-time">{{ \App\Support\UserTime::local($a->due_at, $tz)->format('H:i') }}</div>
                <div>
                    <div class="ag-title {{ $a->status === 'done' ? 'done' : '' }}"><span class="kind {{ $a->isOverdue() ? 'overdue' : 'plan' }}">{{ $a->kind }}</span><a href="{{ route('crm.activities.show', $a) }}">{{ $a->title }}</a></div>
                    <div class="ag-meta">{{ $a->relatedName() }}@if($a->duration_minutes) · {{ $a->duration_minutes }} min @endif</div>
                </div>
                <div class="ag-acts">
                    @can('update', $a)
                        <a class="btn light" href="#" data-modal="finish-{{ $a->crm_activity_id }}">Finish</a>
                    @endcan
                </div>
            </div>
            @can('update', $a)
                @include('crm.activities._finish', ['item' => $a])
            @endcan
        @empty
            @if(($plans[$sk] ?? collect())->isEmpty())<p class="muted">Nothing planned for this day.</p>@endif
        @endforelse
        @foreach(($plans[$sk] ?? collect()) as $e)
            <div class="ag-item">
                <div class="ag-time">{{ $e->all_day ? 'All day' : \App\Support\UserTime::local($e->start_at, $tz)->format('H:i') }}</div>
                <div>
                    <div class="ag-title {{ $e->isDone() ? 'done' : '' }}"><span class="kind plan mod-crm">CRM plan</span>{{ $e->title }}</div>
                    @if($e->notes)<div class="ag-meta" style="white-space:pre-wrap">{{ $e->notes }}</div>@endif
                </div>
                <div class="ag-acts"><a class="btn light" href="{{ route('calendar.index', ['month' => $ym, 'day' => $sk]) }}">Open in calendar</a></div>
            </div>
        @endforeach
    </div>
</div>

<x-modal id="crm-plan-modal" marker="event-new" title="Plan something" :action="route('crm.calendar.store')" submit="Plan it" :open="request()->boolean('new')">
    @include('crm.activities._plan-fields', ['item' => new \App\Models\CrmActivity(['kind' => 'task']), 'askKind' => true, 'scope' => 'event-new', 'defaultDue' => $sk.'T09:00'])
</x-modal>
@endsection
