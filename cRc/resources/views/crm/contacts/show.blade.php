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
            @if($record->phone)<a class="btn outline" href="tel:{{ $record->phone }}">Call</a>@endif
            @if($record->email)<a class="btn outline" href="mailto:{{ $record->email }}">Email</a>@endif
            @if($record->whatsapp)<a class="btn outline" href="https://wa.me/{{ preg_replace('/\D/', '', $record->whatsapp) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
            @can('update', $record)<a class="btn outline" data-modal="contact-edit" href="{{ route('crm.contacts.edit', $record) }}">Edit</a>@endcan
            @include('crm._toggle', ['route' => 'crm.contacts.active'])
        </div>
    </div>
    @include('partials.flash')
    @include('crm._details', ['rows' => [
        'Account' => $record->account ? new \Illuminate\Support\HtmlString('<a href="'.e(route('crm.accounts.show', $record->account)).'">'.e($record->account->name).'</a>') : null,
        'Designation' => $record->designation,
        'Department' => $record->department,
        'Email' => $record->email,
        'Phone' => $record->phone,
        'WhatsApp' => $record->whatsapp,
        'Last contacted' => $record->last_contacted_at ? \App\Support\UserTime::local($record->last_contacted_at, \App\Support\UserTime::zone(request()))->format('d M Y, H:i') : 'Never',
        'Owner' => $record->owner?->full_name,
    ]])
</div>

<div class="card">
    <h3 style="margin-top:0">Deals</h3>
    @include('crm.deals._mini', ['deals' => $deals])
</div>

@include('crm._activities')

@can('update', $record)
    <x-modal id="contact-edit" marker="contact-edit" title="Edit contact" :action="route('crm.contacts.update', $record)" method="PUT" submit="Save changes">
        @include('crm.contacts._fields', ['scope' => 'contact-edit'])
    </x-modal>
@endcan
@endsection
