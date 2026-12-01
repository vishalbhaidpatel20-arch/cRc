@extends('layouts.app')
@section('title', $company->name)

@push('assets')
@include('partials.grid-assets')
<style>
    .co-top{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;padding:1.4rem 1.6rem;border:1px solid #e8eaf0;border-radius:14px;box-shadow:0 1px 2px #1f1a5c0f}
    .co-id{display:flex;align-items:center;gap:1rem;min-width:0}
    .co-avatar{flex:0 0 auto;width:56px;height:56px;border-radius:16px;display:grid;place-items:center;font-size:1.5rem;font-weight:700;color:#fff;background:linear-gradient(135deg,#5B4BDB,#2f80ed)}
    .co-avatar.has-logo{background:#fff;border:1px solid #e8eaf0;overflow:hidden}
    .co-avatar img{width:100%;height:100%;object-fit:contain;padding:6px}
    .co-top h2{margin:0;font-size:1.5rem;color:#1f2933;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
    .co-meta{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.5rem}
    .co-chip{font-size:.82rem;color:#52606d;background:#f1f3f9;border-radius:999px;padding:.2rem .7rem}
    .co-actions{display:flex;gap:.5rem;align-items:center}
    .co-tiles{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:.7rem}
    .co-tile{display:flex;align-items:baseline;gap:.5rem;min-width:120px;background:#fff;border:1px solid #e8eaf0;border-left:4px solid var(--c);border-radius:10px;padding:.45rem .85rem;text-decoration:none;box-shadow:0 1px 2px #1f1a5c0f;transition:transform .12s,box-shadow .12s}
    .co-tile:hover{transform:translateY(-2px);box-shadow:0 6px 16px #1f1a5c1f;text-decoration:none}
    .co-tile b{font-size:1.2rem;line-height:1.4;color:#1f2933}
    .co-tile span{font-size:.76rem;color:#7b8794;text-transform:uppercase;letter-spacing:.04em}
    .co-card{margin-top:1rem;background:#fff;border:1px solid #e8eaf0;border-radius:14px;padding:1.2rem 1.4rem 1.4rem;box-shadow:0 1px 2px #1f1a5c0f;min-width:0}
    .co-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:.4rem}
    .co-card-head h3{margin:0;font-size:1.1rem;color:#1f2933}
    .co-card-head .sub{font-size:.82rem;color:#7b8794;margin-top:.1rem}
    .co-nowrap{white-space:nowrap}
</style>
@endpush

@section('content')
@php($isAdmin = auth()->user()->isAdmin())
<div class="co-top" data-region="company-head">
    <div class="co-id">
        @include('partials.company-logo', ['company' => $company, 'class' => 'co-avatar'])
        <div style="min-width:0">
            <h2>{{ $company->name }}
                <span class="tag {{ $company->is_active ? 'on' : 'off' }}">{{ $company->is_active ? 'Active' : 'Inactive' }}</span></h2>
            <div class="co-meta">
                <span class="co-chip">{{ $company->company_code }}</span>
                <span class="co-chip">{{ $company->industry ?: 'No industry' }}</span>
                <span class="co-chip">{{ $company->city ?: 'No city' }}</span>
                <span class="co-chip">{{ $company->email ?: 'No email' }}</span>
                <span class="co-chip">{{ $company->phone ?: 'No phone' }}</span>
            </div>
        </div>
    </div>
    <span class="co-actions">
        @if($isAdmin)
            <a class="btn light" id="edit-company-link" data-modal="company-edit-modal" href="{{ route('companies.edit', $company) }}">Edit</a>
            <form method="POST" action="{{ route('companies.active', $company) }}" style="display:inline">
                @csrf @method('PATCH')
                <button class="btn light" type="submit">{{ $company->is_active ? 'Deactivate' : 'Activate' }}</button>
            </form>
        @endif
    </span>
</div>
@include('partials.flash')

<div data-region="company-body">
    <div class="co-tiles">
        @foreach(['open' => '#5B4BDB', 'in_progress' => '#2b9fd8', 'waiting' => '#f0a23b', 'resolved' => '#2fb37a'] as $s => $color)
            <a class="co-tile" style="--c:{{ $color }}" href="{{ route('tickets.index', ['status' => $s, 'company_id' => $company->company_id]) }}">
                <b>{{ $tickets->where('status', $s)->count() }}</b>
                <span>{{ $s === 'in_progress' ? 'Working' : \App\Models\Ticket::statusLabel($s) }}</span>
            </a>
        @endforeach
    </div>

    <div class="co-card">
        <div class="co-card-head">
            <div>
                <h3>Contacts</h3>
                <div class="sub">People at {{ $company->name }} we talk to</div>
            </div>
            @if($isAdmin)<a class="btn" href="{{ route('contacts.index', ['new' => 1, 'company_id' => $company->company_id]) }}">+ Add contact</a>@endif
        </div>
        <x-grid-skeleton :total="$contacts->count()" />
        <table class="list" data-grid>
            <tr><th>Name</th><th>Position</th><th>Phone</th><th>Email</th><th>Status</th></tr>
            @forelse($contacts as $ct)
                <tr>
                    <td><a href="{{ route('contacts.show', $ct) }}">{{ $ct->full_name }}</a> @if($ct->is_primary)<span class="tag">Primary</span>@endif @include('partials.pin-button', ['type' => 'contact', 'id' => $ct->contact_id])</td>
                    <td>{{ $ct->position }}</td>
                    <td>{{ $ct->phone }}</td>
                    <td>{{ $ct->email }}</td>
                    <td><span class="tag {{ $ct->is_active ? 'on' : 'off' }}">{{ $ct->is_active ? 'Active' : 'Inactive' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No contacts yet.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="co-card">
        <div class="co-card-head">
            <div>
                <h3>Tickets <span class="muted" style="font-weight:normal">({{ $tickets->count() }})</span></h3>
                <div class="sub">Unresolved first, then by priority</div>
            </div>
            <a class="btn outline" href="{{ route('tickets.index', ['status' => 'all', 'company_id' => $company->company_id]) }}">Open in ticket list</a>
        </div>
        <x-grid-skeleton :total="$tickets->count()" :page-size="5" />
        <table class="list" data-grid data-page-size="5">
            <tr><th>No</th><th data-flex="2.6">Title and details</th><th data-flex="1.4">Contact</th><th>Type</th><th>Priority</th><th data-flex="1.2">Status</th>
                @if($isAdmin)<th data-flex="1.4">Assigned to</th>@endif<th data-flex="1.7">Due</th><th data-flex="1.5">Created</th></tr>
            @forelse($tickets as $t)
                <tr>
                    <td class="co-nowrap"><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a> @include('partials.pin-button', ['type' => 'ticket', 'id' => $t->ticket_id])</td>
                    <td><strong class="one-line">{{ $t->title }}</strong>@if($t->description)<div class="muted one-line" style="font-size:.85rem">{{ $t->description }}</div>@endif</td>
                    <td>{{ $t->contact->full_name }}</td>
                    <td><span class="pill {{ $t->topic }}">{{ ucfirst($t->topic) }}</span></td>
                    <td><span class="tag {{ $t->priority }}">{{ $t->priority }}</span></td>
                    <td><span class="pill st-{{ $t->status }}">{{ \App\Models\Ticket::statusLabel($t->status) }}</span></td>
                    @if($isAdmin)<td>{!! $t->assignee ? e($t->assignee->full_name) : '<span class="muted">Unassigned</span>' !!}</td>@endif
                    <td>@if($t->due_at)<span class="nw co-nowrap {{ $t->isOverdue() ? 'overdue' : 'muted' }}">{{ $t->due_at->format('j M Y') }}</span>@else<span class="muted">-</span>@endif</td>
                    <td><span class="co-nowrap">{{ $t->created_at->format('j M Y') }}</span><div class="muted co-nowrap" style="font-size:.8rem">Updated {{ $t->updated_at->format('j M') }}</div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $isAdmin ? 9 : 8 }}" class="muted">No tickets for this company yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

@if($isAdmin)
    <x-modal id="company-edit-modal" marker="company-edit" title="Edit company" :action="route('companies.update', $company)" method="PUT" submit="Save changes"
             :note="'Code: '.$company->company_code">
        @include('companies._fields')
    </x-modal>
@endif
@endsection
