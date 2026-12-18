@extends('layouts.app')
@section('title', ucfirst($slug))

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
<div hidden data-no-footer></div>
@include('crm.activities._cards', ['current' => $filters['due'] === 'overdue' ? 'overdue' : $filters['status']])
<div class="card">
    <div class="crm-head">
        <h2>{{ ucfirst($slug) }}</h2>
        <div class="crm-actions">
            <a class="btn outline" href="{{ route('crm.calendar.index') }}">Calendar</a>
            <a class="btn" id="new-{{ $kind }}-link" data-modal="plan-modal" href="{{ route('crm.'.$slug.'.index', ['new' => 1]) }}">+ Plan {{ $kind === 'task' ? 'a task' : 'a '.$kind }}</a>
        </div>
    </div>
    @include('partials.flash')

    <form method="GET" class="filters">
        <input name="q" value="{{ $filters['q'] }}" placeholder="Search" title="Search title and notes" autocomplete="off">
        @if($filters['status'] !== 'open')<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif   {{-- chosen with the status cards --}}
        <select name="due" aria-label="Due">
            <option value="">Any time</option>
            <option value="overdue" @selected($filters['due'] === 'overdue')>Overdue</option>
            <option value="today" @selected($filters['due'] === 'today')>Due today</option>
            <option value="week" @selected($filters['due'] === 'week')>Next 7 days</option>
        </select>
        @if($owners->isNotEmpty())
            <select name="owner_id" aria-label="For">
                <option value="">Anyone</option>
                @foreach($owners as $o)<option value="{{ $o->user_id }}" @selected((string) $filters['owner_id'] === (string) $o->user_id)>{{ $o->full_name }}</option>@endforeach
            </select>
        @endif
        <noscript><button class="btn" type="submit">Search</button></noscript>
    </form>

    <div data-region="results">
        <x-grid-skeleton :total="$items->count()" />
        <table class="list" data-grid>
            <tr><th>Due</th><th data-flex="3">Title</th><th>About</th><th>Status</th>@if($kind !== 'task')<th>Minutes</th>@endif<th>For</th><th data-nosort></th></tr>
            @forelse($items as $a)
                <tr id="activity-{{ $a->crm_activity_id }}">
                    <td class="nw">{{ \App\Support\UserTime::local($a->due_at, $tz)->format('d M Y, H:i') }}</td>
                    <td><a href="{{ route('crm.activities.show', $a) }}">{{ $a->title }}</a>@if($a->body)<div class="muted" style="white-space:pre-wrap">{{ \Illuminate\Support\Str::limit($a->body, 140) }}</div>@endif</td>
                    <td>
                        @if($a->deal)<a href="{{ route('crm.deals.show', $a->deal) }}">{{ $a->deal->name }}</a>
                        @elseif($a->contact)<a href="{{ route('crm.contacts.show', $a->contact) }}">{{ $a->contact->name }}</a>
                        @elseif($a->account)<a href="{{ route('crm.accounts.show', $a->account) }}">{{ $a->account->name }}</a>
                        @elseif($a->lead)<a href="{{ route('crm.leads.show', $a->lead) }}">{{ $a->lead->name }}</a>@endif
                    </td>
                    <td><span class="pill act-{{ $a->isOverdue() ? 'overdue' : $a->status }}">{{ $a->isOverdue() ? 'Overdue' : \App\Models\CrmActivity::label($a->status) }}</span>@if($a->outcome) <span class="muted">{{ \App\Models\CrmActivity::label($a->outcome) }}</span>@endif</td>
                    @if($kind !== 'task')<td>{{ $a->duration_minutes }}</td>@endif
                    <td>{{ $a->user?->full_name }}</td>
                    <td style="white-space:nowrap">
                        @can('update', $a)
                            <a href="#activity-{{ $a->crm_activity_id }}" data-modal="plan-edit-{{ $a->crm_activity_id }}">Edit</a>
                            <a class="btn light" href="#activity-{{ $a->crm_activity_id }}" data-modal="finish-{{ $a->crm_activity_id }}">Finish</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $kind !== 'task' ? 7 : 6 }}" class="muted">Nothing here.</td></tr>
            @endforelse
        </table>

        @foreach($items as $a)
            @can('update', $a)
                <x-modal :id="'plan-edit-'.$a->crm_activity_id" :marker="'event-edit-'.$a->crm_activity_id" :title="'Edit '.$kind" :action="route('crm.activities.update', $a)" method="PUT" submit="Save changes">
                    @include('crm.activities._plan-fields', ['item' => $a, 'scope' => 'event-edit-'.$a->crm_activity_id])
                </x-modal>
                @include('crm.activities._finish', ['item' => $a])
            @endcan
        @endforeach
        {{ $items->links('partials.pager') }}
    </div>
</div>

<x-modal id="plan-modal" marker="event-new" :title="'Plan '.($kind === 'task' ? 'a task' : 'a '.$kind)" :action="route('crm.'.$slug.'.store')" submit="Plan it" :open="request()->boolean('new')">
    @include('crm.activities._plan-fields', ['item' => new \App\Models\CrmActivity(['kind' => $kind]), 'scope' => 'event-new'])
</x-modal>
@endsection
