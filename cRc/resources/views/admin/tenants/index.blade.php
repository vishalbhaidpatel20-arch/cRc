@extends('layouts.app')
@section('title', 'Tenants')
@php($highlight = session('highlight'))

@push('assets')
@include('partials.grid-assets')
@endpush

@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2 style="margin:0">Tenants</h2>
        <a class="btn" data-modal="tenant-modal" href="{{ route('admin.tenants.create') }}">+ New tenant</a>
    </div>
    @include('partials.flash')

    <div data-region="results">
        <x-grid-skeleton :total="$tenants->count()" />
        <table class="list" data-grid>
            <tr><th>Name</th><th>Domain</th><th>Plan</th><th>Status</th><th>Created</th></tr>
            @forelse($tenants as $tenant)
                @php($domain = $tenant->domains->first()?->domain)
                <tr @class(['row-new' => $highlight === $tenant->id])>
                    <td>{{ $tenant->name }} @if($highlight === $tenant->id)<span class="pill green">New</span>@endif</td>
                    <td>
                        @if($domain)
                            <a href="{{ (request()->isSecure() ? 'https' : 'http').'://'.$domain }}" target="_blank" rel="noopener">{{ $domain }}</a>
                        @else
                            <span class="muted">Not configured</span>
                        @endif
                        <a href="{{ route('admin.tenants.domain.edit', $tenant) }}">{{ $domain ? 'Edit' : 'Configure' }}</a>
                    </td>
                    <td>{{ $tenant->plan ? ucfirst($tenant->plan) : 'Not set' }}</td>
                    <td><span class="pill {{ $tenant->status === \App\Models\Tenant::STATUS_ACTIVE ? 'green' : 'late' }}">{{ ucfirst($tenant->status) }}</span></td>
                    <td>{{ $tenant->created_at?->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No tenants found.</td></tr>
            @endforelse
        </table>
        {{ $tenants->links('partials.pager') }}
    </div>
</div>

<x-modal id="tenant-modal" marker="tenant" title="New tenant" :action="route('admin.tenants.store')"
         submit="Create tenant" note="The tenant database and migrations are created automatically."
         :open="request()->boolean('new')">
    @include('admin.tenants._fields')
</x-modal>
@endsection
