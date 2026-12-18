@extends('layouts.app')
@section('title', $record->name)

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
<div class="card">
    <div class="crm-head">
        <h2>{{ $record->name }} <span class="pill camp-{{ $record->status }}">{{ \App\Models\CrmCampaign::label($record->status) }}</span> @unless($record->is_active)<span class="tag off">Inactive</span>@endunless</h2>
        <div class="crm-actions">
            @can('manageMembers', $record)<a class="btn" id="add-members-link" data-modal="members-modal" href="{{ route('crm.campaigns.show', $record) }}#members">+ Add members</a>@endcan
            @can('update', $record)<a class="btn outline" data-modal="campaign-edit" href="{{ route('crm.campaigns.edit', $record) }}">Edit</a>@endcan
            @include('crm._toggle', ['route' => 'crm.campaigns.active'])
        </div>
    </div>
    @include('partials.flash')

    <div class="crm-stats" data-region="results">
        <div class="crm-stat"><span>Members</span><b>{{ $results['members'] }}</b></div>
        <div class="crm-stat"><span>Contacted</span><b>{{ $results['contacted'] }}</b></div>
        <div class="crm-stat"><span>Responded</span><b>{{ $results['responded'] }}</b><span>{{ $results['members'] ? round($results['responded'] * 100 / $results['members']).'%' : '—' }}</span></div>
        <div class="crm-stat"><span>Leads from it</span><b>{{ $results['leads'] }}</b><span>{{ $results['converted'] }} converted</span></div>
        <div class="crm-stat"><span>Deals won</span><b>{{ $results['deals_won'] }}</b><span>{{ number_format($results['won_amount'], 0) }}</span></div>
    </div>

    @include('crm._details', ['rows' => [
        'Channel' => \App\Models\CrmCampaign::label($record->channel),
        'Runs' => trim(($record->starts_on?->format('d M Y') ?? '').' – '.($record->ends_on?->format('d M Y') ?? ''), ' –'),
        'Budget' => number_format((float) $record->budget, 2),
        'Owner' => $record->owner?->full_name,
    ]])
</div>

<div class="card" id="members">
    <h3 style="margin-top:0">Members</h3>
    <div data-region="members">
        <x-grid-skeleton :total="$members->count()" :page-size="10" />
        <table class="list" data-grid data-page-size="10">
            <tr><th>Name</th><th>Type</th><th>Email</th><th>Status</th><th>Responded</th><th data-nosort></th></tr>
            @forelse($members as $m)
                <tr>
                    <td>@if($m->lead)<a href="{{ route('crm.leads.show', $m->lead) }}">{{ $m->lead->name }}</a>@elseif($m->contact)<a href="{{ route('crm.contacts.show', $m->contact) }}">{{ $m->contact->name }}</a>@endif</td>
                    <td>{{ $m->lead ? 'Lead' : 'Contact' }}</td>
                    <td>{{ $m->lead?->email ?? $m->contact?->email }}</td>
                    <td><span class="pill mem-{{ $m->status }}">{{ \App\Models\CrmCampaign::label($m->status) }}</span></td>
                    <td class="muted">{{ $m->responded_at ? \App\Support\UserTime::local($m->responded_at, \App\Support\UserTime::zone(request()))->format('d M Y') : '' }}</td>
                    <td style="white-space:nowrap">
                        @can('manageMembers', $record)
                            <form method="POST" action="{{ route('crm.campaigns.members.status', [$record, $m->crm_campaign_member_id]) }}" style="display:inline-flex;gap:.3rem">
                                @csrf @method('PATCH')
                                <select name="status" aria-label="Member status">
                                    @foreach(\App\Models\CrmCampaignMember::STATUSES as $s)<option value="{{ $s }}" @selected($m->status === $s)>{{ \App\Models\CrmCampaign::label($s) }}</option>@endforeach
                                </select>
                                <button class="btn light" type="submit">Save</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No members yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

@can('manageMembers', $record)
    <x-modal id="members-modal" marker="campaign-members" title="Add members" :action="route('crm.campaigns.members.store', $record)" submit="Add"
             note="Hold Ctrl (or Cmd) to pick several. Only your own leads and contacts are listed.">
        @php($mo = old('_modal') === 'campaign-members')
        <label>Leads</label>
        <select name="lead_ids[]" multiple size="6">
            @foreach($pickLeads as $l)<option value="{{ $l->crm_lead_id }}" @selected($mo && in_array($l->crm_lead_id, (array) old('lead_ids', [])))>{{ $l->name }}</option>@endforeach
        </select>
        @if($mo && $errors->has('lead_ids'))<div class="error">{{ $errors->first('lead_ids') }}</div>@endif
        <label>Contacts</label>
        <select name="contact_ids[]" multiple size="6">
            @foreach($pickContacts as $c)<option value="{{ $c->crm_contact_id }}" @selected($mo && in_array($c->crm_contact_id, (array) old('contact_ids', [])))>{{ $c->name }}</option>@endforeach
        </select>
        @if($mo && $errors->has('contact_ids'))<div class="error">{{ $errors->first('contact_ids') }}</div>@endif
    </x-modal>
@endcan

@can('update', $record)
    <x-modal id="campaign-edit" marker="campaign-edit" title="Edit campaign" :action="route('crm.campaigns.update', $record)" method="PUT" submit="Save changes">
        @include('crm.campaigns._fields', ['scope' => 'campaign-edit'])
    </x-modal>
@endcan
@endsection
