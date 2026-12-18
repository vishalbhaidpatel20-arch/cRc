@extends('crm._list')
@section('title', 'Accounts')
@section('heading', 'Accounts')
@section('search-hint', 'Search name, industry, city, email, phone')

@section('actions')
    <a class="btn" id="new-account-link" data-modal="account-modal" href="{{ route('crm.accounts.create') }}">+ New account</a>
@endsection

@section('filters')
    <select name="industry" aria-label="Industry">
        <option value="">Any industry</option>
        @foreach($filterValues['industry'] as $v)<option value="{{ $v }}" @selected($filters['industry'] === $v)>{{ $v }}</option>@endforeach
    </select>
    <select name="city" aria-label="City">
        <option value="">Any city</option>
        @foreach($filterValues['city'] as $v)<option value="{{ $v }}" @selected($filters['city'] === $v)>{{ $v }}</option>@endforeach
    </select>
@endsection

@section('table')
    <tr><th>Name</th><th>Industry</th><th>City</th><th>Contacts</th><th>Open deals</th>@if($owners->isNotEmpty())<th>Owner</th>@endif<th>Added</th><th data-nosort></th></tr>
    @forelse($records as $a)
        <tr id="account-{{ $a->crm_account_id }}">
            <td><a href="{{ route('crm.accounts.show', $a) }}">{{ $a->name }}</a> @unless($a->is_active)<span class="tag off">Inactive</span>@endunless @include('partials.pin-button', ['type' => 'account', 'id' => $a->crm_account_id])</td>
            <td>{{ $a->industry }}</td>
            <td>{{ $a->city }}</td>
            <td>{{ $a->contacts_count }}</td>
            <td>{{ $a->open_deals_count }}</td>
            @if($owners->isNotEmpty())<td>{{ $a->owner?->full_name }}</td>@endif
            <td class="muted">{{ $a->created_at?->format('d M Y') }}</td>
            <td style="white-space:nowrap">
                @can('update', $a)<a href="{{ route('crm.accounts.edit', $a) }}" data-modal="account-edit-{{ $a->crm_account_id }}">Edit</a>@endcan
                @include('crm._toggle', ['record' => $a, 'route' => 'crm.accounts.active'])
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ $owners->isNotEmpty() ? 8 : 7 }}" class="muted">No accounts found.</td></tr>
    @endforelse
@endsection

@section('row-modals')
    @foreach($records as $a)
        @can('update', $a)
            <x-modal :id="'account-edit-'.$a->crm_account_id" :marker="'company-edit-'.$a->crm_account_id" title="Edit account" :action="route('crm.accounts.update', $a)" method="PUT" submit="Save changes">
                @include('crm.accounts._fields', ['record' => $a, 'scope' => 'company-edit-'.$a->crm_account_id])
            </x-modal>
        @endcan
    @endforeach
@endsection

@section('modals')
<x-modal id="account-modal" marker="company-new" title="New account" :action="route('crm.accounts.store')" submit="Create account" :open="request()->boolean('new')">
    @include('crm.accounts._fields', ['record' => $blank, 'scope' => 'company-new'])
</x-modal>
@endsection
