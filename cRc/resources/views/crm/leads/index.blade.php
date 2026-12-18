@extends('layouts.app')
@section('title', 'Leads')
@php($isAdmin = auth()->user()->isAdmin())
@php($highlight = session('highlight'))

@push('assets')
@include('partials.grid-assets')
@endpush

@section('content')
<div hidden data-no-footer></div>
@include('crm.leads._cards', ['current' => $leadStatus])
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem">
        <h2 style="margin:0">Leads</h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <a class="btn outline" href="{{ route('crm.reports.owners') }}">Owner report</a>
            <a class="btn" id="new-lead-link" data-modal="lead-modal" href="{{ route('crm.leads.create') }}">+ New lead</a>
        </div>
    </div>
    @include('partials.flash')

    <form method="GET" class="filters">
        <input name="q" value="{{ request('q') }}" placeholder="Search" title="Search name, company, email, phone" autocomplete="off">
        @if($leadStatus !== '')<input type="hidden" name="lead_status" value="{{ $leadStatus }}">@endif   {{-- chosen with the status cards --}}
        <select name="source_id" aria-label="Source">
            <option value="">Any source</option>
            @foreach($filterSources as $s)<option value="{{ $s->crm_source_id }}" @selected(request('source_id') == $s->crm_source_id)>{{ $s->name }}</option>@endforeach
        </select>
        @if($isAdmin)
            <select name="owner_id" aria-label="Owner">
                <option value="">Any owner</option>
                @foreach($owners as $o)<option value="{{ $o->user_id }}" @selected(request('owner_id') == $o->user_id)>{{ $o->full_name }}</option>@endforeach
            </select>
        @endif
        <select name="status" aria-label="Active or inactive">
            <option value="active" @selected($active === 'active')>Active</option>
            <option value="inactive" @selected($active === 'inactive')>Inactive</option>
            <option value="all" @selected($active === 'all')>All</option>
        </select>
        <noscript><button class="btn" type="submit">Search</button></noscript>
    </form>

<div data-region="results">
    <x-grid-skeleton :total="$leads->count()" />
    <table class="list" data-grid>
        <tr><th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Source</th><th>Status</th><th>Score</th>@if($isAdmin)<th>Owner</th>@endif<th>Added</th><th data-nosort></th></tr>
        @forelse($leads as $l)
            <tr @class(['row-new' => $highlight === $l->crm_lead_id]) id="lead-{{ $l->crm_lead_id }}">
                <td><a href="{{ route('crm.leads.show', $l) }}">{{ $l->name }}</a>@if($highlight === $l->crm_lead_id) <span class="pill green">New</span>@endif @unless($l->is_active) <span class="tag off">Inactive</span>@endunless @include('partials.pin-button', ['type' => 'lead', 'id' => $l->crm_lead_id])</td>
                <td>{{ $l->company_name }}</td>
                <td>{{ $l->email }}</td>
                <td>{{ $l->phone }}</td>
                <td>{{ $l->source?->name }}</td>
                <td><span class="pill lead-{{ $l->status }}">{{ \App\Models\CrmLead::statusLabel($l->status) }}</span></td>
                <td>{{ $l->score }}</td>
                @if($isAdmin)<td>{{ $l->owner?->full_name }}</td>@endif
                <td class="muted">{{ $l->created_at?->format('d M Y') }}</td>
                <td style="white-space:nowrap">
                    @can('update', $l)<a href="{{ route('crm.leads.edit', $l) }}" data-modal="lead-edit-{{ $l->crm_lead_id }}">Edit</a>@endcan
                    <form method="POST" action="{{ route('crm.leads.active', $l) }}" style="display:inline">
                        @csrf @method('PATCH')
                        <button class="btn light" type="submit">{{ $l->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 10 : 9 }}" class="muted">No leads found.</td></tr>
        @endforelse
    </table>

    @foreach($leads as $l)
        @can('update', $l)
            <x-modal :id="'lead-edit-'.$l->crm_lead_id" :marker="'lead-edit-'.$l->crm_lead_id" title="Edit lead" :action="route('crm.leads.update', $l)" method="PUT" submit="Save changes">
                @include('crm.leads._fields', ['lead' => $l, 'sources' => $sources, 'formOwners' => $formOwners, 'scope' => 'lead-edit-'.$l->crm_lead_id])
            </x-modal>
        @endcan
    @endforeach
    {{ $leads->links('partials.pager') }}
</div>
</div>

<x-modal id="lead-modal" marker="lead-new" title="New lead" :action="route('crm.leads.store')" submit="Create lead" :open="request()->boolean('new')">
    @include('crm.leads._fields', ['lead' => $newLead, 'scope' => 'lead-new'])
</x-modal>

@include('crm._styles')
@endsection
