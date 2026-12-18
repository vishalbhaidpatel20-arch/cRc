@extends('crm._list')
@section('title', 'Deals')
@section('heading', 'Deals')
@section('search-hint', 'Search deal name')

@section('actions')
    <a class="btn outline" href="{{ route('crm.deals.board') }}">Pipeline board</a>
    <a class="btn" id="new-deal-link" data-modal="deal-modal" href="{{ route('crm.deals.create') }}">+ New deal</a>
@endsection

@section('above')
    @include('crm.deals._pipeline')
@endsection

@section('filters')
    <select name="stage" aria-label="Stage">
        <option value="">Any stage</option>
        <option value="open" @selected($filters['stage'] === 'open')>Open (not won or lost)</option>
        @foreach(\App\Models\CrmDeal::STAGES as $s)<option value="{{ $s }}" @selected($filters['stage'] === $s)>{{ \App\Models\CrmDeal::stageLabel($s) }}</option>@endforeach
    </select>
    <select name="account_id" aria-label="Account">
        <option value="">Any account</option>
        @foreach($filterAccounts as $a)<option value="{{ $a->crm_account_id }}" @selected((string) $filters['account_id'] === (string) $a->crm_account_id)>{{ $a->name }}</option>@endforeach
    </select>
    <select name="closing" aria-label="Closing">
        <option value="">Any close date</option>
        <option value="month" @selected($filters['closing'] === 'month')>Closing this month</option>
    </select>
@endsection

@section('table')
    <tr><th>Deal</th><th>Account</th><th>Stage</th><th>Amount</th><th>Chance</th><th>Weighted</th><th>Expected close</th>@if($owners->isNotEmpty())<th>Owner</th>@endif<th data-nosort></th></tr>
    @forelse($records as $d)
        <tr id="deal-{{ $d->crm_deal_id }}">
            <td><a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a> @unless($d->is_active)<span class="tag off">Inactive</span>@endunless @include('partials.pin-button', ['type' => 'deal', 'id' => $d->crm_deal_id])</td>
            <td>@if($d->account)<a href="{{ route('crm.accounts.show', $d->account) }}">{{ $d->account->name }}</a>@endif</td>
            <td><span class="pill deal-{{ $d->stage }}">{{ \App\Models\CrmDeal::stageLabel($d->stage) }}</span></td>
            <td>{{ number_format((float) $d->amount, 2) }}</td>
            <td>{{ $d->chance }}%</td>
            <td>{{ number_format($d->weightedAmount(), 2) }}</td>
            <td>{{ $d->expected_close?->format('d M Y') }}</td>
            @if($owners->isNotEmpty())<td>{{ $d->owner?->full_name }}</td>@endif
            <td style="white-space:nowrap">
                @can('update', $d)<a href="{{ route('crm.deals.edit', $d) }}" data-modal="deal-edit-{{ $d->crm_deal_id }}">Edit</a>@endcan
                @include('crm._toggle', ['record' => $d, 'route' => 'crm.deals.active'])
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ $owners->isNotEmpty() ? 9 : 8 }}" class="muted">No deals found.</td></tr>
    @endforelse
@endsection

@section('row-modals')
    @foreach($records as $d)
        @can('update', $d)
            <x-modal :id="'deal-edit-'.$d->crm_deal_id" :marker="'deal-edit-'.$d->crm_deal_id" title="Edit deal" :action="route('crm.deals.update', $d)" method="PUT" submit="Save changes">
                @include('crm.deals._fields', ['record' => $d, 'scope' => 'deal-edit-'.$d->crm_deal_id])
            </x-modal>
        @endcan
    @endforeach
@endsection

@section('modals')
<x-modal id="deal-modal" marker="deal-new" title="New deal" :action="route('crm.deals.store')" submit="Create deal" :open="request()->boolean('new')">
    @include('crm.deals._fields', ['record' => $blank, 'scope' => 'deal-new'])
</x-modal>
@endsection
