@extends('layouts.app')
@php($isAdmin = auth()->user()->isAdmin())
@php($highlight = session('highlight'))
@section('title', $isAdmin ? 'Tickets' : 'My tickets')

@push('assets')
@include('partials.grid-assets')
@endpush

@section('content')
<div hidden data-no-footer></div>
@include('partials.status-cards', ['cards' => [
    ['label' => 'All tickets', 'count' => $counts['all'], 'tone' => 'all', 'url' => route('tickets.index', ['status' => 'all']), 'on' => $status === 'all'],
    ['label' => 'Open', 'count' => $counts['open'], 'tone' => 'blue', 'url' => route('tickets.index'), 'on' => $status === 'open'],
    ['label' => 'In progress', 'count' => $counts['in_progress'], 'tone' => 'violet', 'url' => route('tickets.index', ['status' => 'in_progress']), 'on' => $status === 'in_progress'],
    ['label' => 'Waiting', 'count' => $counts['waiting'], 'tone' => 'amber', 'url' => route('tickets.index', ['status' => 'waiting']), 'on' => $status === 'waiting'],
    ['label' => 'Resolved', 'count' => $counts['resolved'], 'tone' => 'green', 'url' => route('tickets.index', ['status' => 'resolved']), 'on' => $status === 'resolved'],
]])
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2 style="margin:0">{{ $isAdmin ? 'Tickets' : 'My tickets' }}</h2>
        <a class="btn" id="new-ticket-link" data-modal="ticket-modal" href="{{ route('tickets.create') }}">+ New ticket</a>
    </div>
    @include('partials.flash')

    <form method="GET" class="filters">
        @if($status !== 'open')<input type="hidden" name="status" value="{{ $status }}">@endif
        <input name="q" value="{{ request('q') }}" placeholder="Search" title="Search ticket no, title, description" autocomplete="off">
        <select name="priority">
            <option value="">Any priority</option>
            @foreach(array_reverse(\App\Models\Ticket::PRIORITIES) as $p)
                <option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>
            @endforeach
        </select>
        <select name="company_id">
            <option value="">All companies</option>
            @foreach($companies as $c)
                <option value="{{ $c->company_id }}" @selected(request('company_id') == $c->company_id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @if($isAdmin)
            <select name="assigned">
                <option value="">Anyone</option>
                <option value="unassigned" @selected(request('assigned') === 'unassigned')>Unassigned</option>
                @foreach($agents as $a)
                    <option value="{{ $a->user_id }}" @selected(request('assigned') == $a->user_id)>{{ $a->full_name }}</option>
                @endforeach
            </select>
        @endif
        <label style="align-self:center"><input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue'))> Overdue only</label>
        <noscript><button class="btn" type="submit">Filter</button></noscript>
    </form>

<div data-region="results">
    <x-grid-skeleton :total="$tickets->count()" />
    <table class="list" data-grid>
        <tr><th>No</th><th>Title</th><th>Company / contact</th><th>Type</th><th>Priority</th><th>Status</th>
            @if($isAdmin)<th>Assigned to</th>@endif<th>Due</th></tr>
        @forelse($tickets as $t)
            <tr @class(['row-new' => $highlight === $t->ticket_id]) id="ticket-{{ $t->ticket_id }}">
                <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a>@if($highlight === $t->ticket_id) <span class="pill green">New</span>@endif @include('partials.pin-button', ['type' => 'ticket', 'id' => $t->ticket_id])</td>
                <td>{{ $t->title }}</td>
                <td>{{ $t->company->name }}<br><span class="muted">{{ $t->contact->full_name }}</span></td>
                <td><span class="pill {{ $t->topic }}">{{ ucfirst($t->topic) }}</span></td>
                <td><span class="tag {{ $t->priority }}">{{ $t->priority }}</span></td>
                <td><span class="pill st-{{ $t->status }}">{{ \App\Models\Ticket::statusLabel($t->status) }}</span></td>
                @if($isAdmin)<td>{!! $t->assignee ? e($t->assignee->full_name) : '<span class="muted">Unassigned</span>' !!}</td>@endif
                <td class="{{ $t->isOverdue() ? 'overdue' : 'muted' }}">{{ $t->due_at?->format('d M Y') ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 8 : 7 }}" class="muted">No tickets found.</td></tr>
        @endforelse
    </table>
    {{ $tickets->links('partials.pager') }}
</div>
</div>

<x-modal id="ticket-modal" marker="ticket" title="New ticket" :action="route('tickets.store')" submit="Create ticket" wide
         :open="request()->boolean('new')">
    @include('tickets._fields', ['ticket' => $newTicket, 'editing' => false])
</x-modal>
@endsection
