{{--
  Shared CRM list page. A module view extends it and fills: title, heading, actions, above (optional), filters (its own
  selects), table (the grid's rows) and modals. Expects $records (paginator), $filters, $owners (admins only).
--}}
@extends('layouts.app')

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
<div hidden data-no-footer></div>
<div class="card">
    <div class="crm-head">
        <h2>@yield('heading')</h2>
        <div class="crm-actions">@yield('actions')</div>
    </div>
    @include('partials.flash')
    @yield('above')

    <form method="GET" class="filters">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search" title="@yield('search-hint', 'Search')" autocomplete="off">
        @yield('filters')
        @if($owners->isNotEmpty())
            <select name="owner_id" aria-label="Owner">
                <option value="">Any owner</option>
                @foreach($owners as $o)<option value="{{ $o->user_id }}" @selected((string) ($filters['owner_id'] ?? '') === (string) $o->user_id)>{{ $o->full_name }}</option>@endforeach
            </select>
        @endif
        @hasSection('no-active-filter')
        @else
            <select name="status" aria-label="Active or inactive">
                <option value="active" @selected(($filters['active'] ?? 'active') === 'active')>Active</option>
                <option value="inactive" @selected(($filters['active'] ?? '') === 'inactive')>Inactive</option>
                <option value="all" @selected(($filters['active'] ?? '') === 'all')>All</option>
            </select>
        @endif
        <noscript><button class="btn" type="submit">Search</button></noscript>
    </form>

    <div data-region="results">
        <x-grid-skeleton :total="$records->count()" />
        <table class="list" data-grid>
            @yield('table')
        </table>
        @yield('row-modals')
        {{ $records->links('partials.pager') }}
    </div>
</div>
@yield('modals')
@endsection
