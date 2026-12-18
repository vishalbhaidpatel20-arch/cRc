@extends('layouts.app')
@section('title', $record->name)

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
<div class="card">
    <div class="crm-head">
        <h2>{{ $record->name }} @unless($record->is_active)<span class="tag off">Inactive</span>@endunless</h2>
        <div class="crm-actions">
            @can('update', $record)<a class="btn outline" data-modal="account-edit" href="{{ route('crm.accounts.edit', $record) }}">Edit</a>@endcan
            @include('crm._toggle', ['route' => 'crm.accounts.active'])
        </div>
    </div>
    @include('partials.flash')
    @include('crm._details', ['rows' => [
        'Industry' => $record->industry,
        'Website' => $record->website ? new \Illuminate\Support\HtmlString('<a href="'.e($record->website).'" target="_blank" rel="noopener">'.e($record->website).'</a>') : null,
        'Email' => $record->email ? new \Illuminate\Support\HtmlString('<a href="mailto:'.e($record->email).'">'.e($record->email).'</a>') : null,
        'Phone' => $record->phone ? new \Illuminate\Support\HtmlString('<a href="tel:'.e($record->phone).'">'.e($record->phone).'</a>') : null,
        'City' => trim($record->city.($record->country ? ', '.$record->country : ''), ', '),
        'Owner' => $record->owner?->full_name,
        'Added' => $record->created_at?->format('d M Y'),
    ]])
</div>

<div class="card">
    <div class="crm-head">
        <h3 style="margin:0">Contacts</h3>
        @if($record->is_active)<a class="btn outline" href="{{ route('crm.contacts.index', ['new' => 1, 'account_id' => $record->crm_account_id]) }}">+ Add contact</a>@endif
    </div>
    <div data-region="contacts">
        <x-grid-skeleton :total="$contacts->count()" :page-size="6" />
        <table class="list" data-grid data-page-size="6">
            <tr><th>Name</th><th>Designation</th><th>Email</th><th>Phone</th></tr>
            @forelse($contacts as $c)
                <tr>
                    <td><a href="{{ route('crm.contacts.show', $c) }}">{{ $c->name }}</a> @unless($c->is_active)<span class="tag off">Inactive</span>@endunless</td>
                    <td>{{ $c->designation }}</td>
                    <td>{{ $c->email }}</td>
                    <td>{{ $c->phone }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No contacts yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<div class="card">
    <div class="crm-head">
        <h3 style="margin:0">Deals</h3>
        @if($record->is_active)<a class="btn outline" href="{{ route('crm.deals.index', ['new' => 1, 'account_id' => $record->crm_account_id]) }}">+ Add deal</a>@endif
    </div>
    @include('crm.deals._mini', ['deals' => $deals])
</div>

@include('crm._activities')

@can('update', $record)
    <x-modal id="account-edit" marker="company-edit" title="Edit account" :action="route('crm.accounts.update', $record)" method="PUT" submit="Save changes">
        @include('crm.accounts._fields', ['scope' => 'company-edit'])
    </x-modal>
@endcan
@endsection
