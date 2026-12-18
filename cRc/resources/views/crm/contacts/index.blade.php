@extends('crm._list')
@section('title', 'CRM contacts')
@section('heading', 'Contacts')
@section('search-hint', 'Search name, email, phone, designation')

@section('actions')
    <a class="btn" id="new-contact-link" data-modal="contact-modal" href="{{ route('crm.contacts.create') }}">+ New contact</a>
@endsection

@section('filters')
    <select name="account_id" aria-label="Account">
        <option value="">Any account</option>
        @foreach($filterAccounts as $a)<option value="{{ $a->crm_account_id }}" @selected((string) $filters['account_id'] === (string) $a->crm_account_id)>{{ $a->name }}</option>@endforeach
    </select>
@endsection

@section('table')
    <tr><th>Name</th><th>Account</th><th>Designation</th><th>Email</th><th>Phone</th><th>Last contacted</th>@if($owners->isNotEmpty())<th>Owner</th>@endif<th data-nosort></th></tr>
    @forelse($records as $c)
        <tr id="crm-contact-{{ $c->crm_contact_id }}">
            <td><a href="{{ route('crm.contacts.show', $c) }}">{{ $c->name }}</a> @unless($c->is_active)<span class="tag off">Inactive</span>@endunless @include('partials.pin-button', ['type' => 'crm_contact', 'id' => $c->crm_contact_id])</td>
            <td>@if($c->account)<a href="{{ route('crm.accounts.show', $c->account) }}">{{ $c->account->name }}</a>@endif</td>
            <td>{{ $c->designation }}</td>
            <td>@if($c->email)<a href="mailto:{{ $c->email }}">{{ $c->email }}</a>@endif</td>
            <td>@if($c->phone)<a href="tel:{{ $c->phone }}">{{ $c->phone }}</a>@endif</td>
            <td class="muted">{{ $c->last_contacted_at ? \App\Support\UserTime::local($c->last_contacted_at, \App\Support\UserTime::zone(request()))->format('d M Y') : 'Never' }}</td>
            @if($owners->isNotEmpty())<td>{{ $c->owner?->full_name }}</td>@endif
            <td style="white-space:nowrap">
                @can('update', $c)<a href="{{ route('crm.contacts.edit', $c) }}" data-modal="contact-edit-{{ $c->crm_contact_id }}">Edit</a>@endcan
                @include('crm._toggle', ['record' => $c, 'route' => 'crm.contacts.active'])
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ $owners->isNotEmpty() ? 8 : 7 }}" class="muted">No contacts found.</td></tr>
    @endforelse
@endsection

@section('row-modals')
    @foreach($records as $c)
        @can('update', $c)
            <x-modal :id="'contact-edit-'.$c->crm_contact_id" :marker="'contact-edit-'.$c->crm_contact_id" title="Edit contact" :action="route('crm.contacts.update', $c)" method="PUT" submit="Save changes">
                @include('crm.contacts._fields', ['record' => $c, 'scope' => 'contact-edit-'.$c->crm_contact_id])
            </x-modal>
        @endcan
    @endforeach
@endsection

@section('modals')
<x-modal id="contact-modal" marker="contact-new" title="New contact" :action="route('crm.contacts.store')" submit="Create contact" :open="request()->boolean('new')">
    @include('crm.contacts._fields', ['record' => $blank, 'scope' => 'contact-new'])
</x-modal>
@endsection
