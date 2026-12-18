@extends('crm._list')
@section('title', 'Campaigns')
@section('heading', 'Campaigns')
@section('search-hint', 'Search campaign name')

@section('actions')
    <a class="btn" id="new-campaign-link" data-modal="campaign-modal" href="{{ route('crm.campaigns.create') }}">+ New campaign</a>
@endsection

@section('filters')
    <select name="campaign_status" aria-label="Campaign status">
        <option value="">Any status</option>
        @foreach(\App\Models\CrmCampaign::STATUSES as $s)<option value="{{ $s }}" @selected($filters['campaign_status'] === $s)>{{ \App\Models\CrmCampaign::label($s) }}</option>@endforeach
    </select>
    <select name="channel" aria-label="Channel">
        <option value="">Any channel</option>
        @foreach(\App\Models\CrmCampaign::CHANNELS as $c)<option value="{{ $c }}" @selected($filters['channel'] === $c)>{{ \App\Models\CrmCampaign::label($c) }}</option>@endforeach
    </select>
@endsection

@section('table')
    <tr><th>Campaign</th><th>Channel</th><th>Status</th><th>Starts</th><th>Ends</th><th>Budget</th><th>Members</th><th>Responded</th><th>Leads</th>@if($owners->isNotEmpty())<th>Owner</th>@endif<th data-nosort></th></tr>
    @forelse($records as $c)
        <tr id="campaign-{{ $c->crm_campaign_id }}">
            <td><a href="{{ route('crm.campaigns.show', $c) }}">{{ $c->name }}</a> @unless($c->is_active)<span class="tag off">Inactive</span>@endunless @include('partials.pin-button', ['type' => 'campaign', 'id' => $c->crm_campaign_id])</td>
            <td>{{ \App\Models\CrmCampaign::label($c->channel) }}</td>
            <td><span class="pill camp-{{ $c->status }}">{{ \App\Models\CrmCampaign::label($c->status) }}</span></td>
            <td>{{ $c->starts_on?->format('d M Y') }}</td>
            <td>{{ $c->ends_on?->format('d M Y') }}</td>
            <td>{{ number_format((float) $c->budget, 2) }}</td>
            <td>{{ $c->members_count }}</td>
            <td>{{ $c->responded_count }}</td>
            <td>{{ $c->leads_count }}</td>
            @if($owners->isNotEmpty())<td>{{ $c->owner?->full_name }}</td>@endif
            <td style="white-space:nowrap">
                @can('update', $c)<a href="{{ route('crm.campaigns.edit', $c) }}" data-modal="campaign-edit-{{ $c->crm_campaign_id }}">Edit</a>@endcan
                @include('crm._toggle', ['record' => $c, 'route' => 'crm.campaigns.active'])
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ $owners->isNotEmpty() ? 11 : 10 }}" class="muted">No campaigns found.</td></tr>
    @endforelse
@endsection

@section('row-modals')
    @foreach($records as $c)
        @can('update', $c)
            <x-modal :id="'campaign-edit-'.$c->crm_campaign_id" :marker="'campaign-edit-'.$c->crm_campaign_id" title="Edit campaign" :action="route('crm.campaigns.update', $c)" method="PUT" submit="Save changes">
                @include('crm.campaigns._fields', ['record' => $c, 'scope' => 'campaign-edit-'.$c->crm_campaign_id])
            </x-modal>
        @endcan
    @endforeach
@endsection

@section('modals')
<x-modal id="campaign-modal" marker="campaign-new" title="New campaign" :action="route('crm.campaigns.store')" submit="Create campaign" :open="request()->boolean('new')">
    @include('crm.campaigns._fields', ['record' => $blank, 'scope' => 'campaign-new'])
</x-modal>
@endsection
