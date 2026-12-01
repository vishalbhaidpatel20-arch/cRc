@extends('layouts.app')
@section('title', 'Companies')
@php($isAdmin = auth()->user()->isAdmin())
@php($highlight = session('highlight'))

@push('assets')
@include('partials.grid-assets')
<style>
    .cl-head h2{font-size:1.6rem;color:#1f2933}
    .cl-sub{margin:.15rem 0 0;font-size:.9rem;color:#7b8794}
    .cl-name{display:flex;align-items:center;gap:.7rem;min-width:0}
    .cl-ava{flex:0 0 auto;width:36px;height:36px;border-radius:10px;display:grid;place-items:center;font-weight:700;font-size:.95rem;color:#fff;background:linear-gradient(135deg,#5B4BDB,#2f80ed)}
    .cl-ava.has-logo{background:#fff;border:1px solid #e8eaf0;overflow:hidden}
    .cl-ava img{width:100%;height:100%;object-fit:contain;padding:3px}
    .cl-name a{font-weight:600}
    .cl-name small{display:block;color:#7b8794;font-size:.8rem;overflow:hidden;text-overflow:ellipsis}
    .cl-code{font-size:.8rem;color:#52606d;background:#f1f3f9;border-radius:6px;padding:.1rem .5rem}
    .filters input[name=q]{background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%237b8794' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='7' cy='7' r='5'/%3E%3Cpath d='M11 11l4 4'/%3E%3C/svg%3E") no-repeat .7rem center;padding-left:2.2rem;border-radius:10px}
    .filters select{border-radius:10px;background:#fff}
</style>
@endpush

@section('content')
<div hidden data-no-footer></div>
<div class="card">
    <div class="cl-head" style="display:flex;justify-content:space-between;align-items:center;gap:1rem">
        <div>
            <h2 style="margin:0">Companies</h2>
            <div data-region="subtitle"><p class="cl-sub">{{ $companies->total() }} {{ \Illuminate\Support\Str::plural('company', $companies->total()) }}{{ $status === 'all' ? '' : ' · '.$status }} &middot; open a company to see its contacts and tickets</p></div>
        </div>
        {{-- A plain link (works without JavaScript); the script below turns it into a pop-up. --}}
        @if($isAdmin)<a class="btn" id="new-company-link" data-modal="company-modal" href="{{ route('companies.create') }}">+ New company</a>@endif
    </div>
    @include('partials.flash')

    <form method="GET" class="filters">
        <input name="q" value="{{ request('q') }}" placeholder="Search" title="Search name, code, city, industry" autocomplete="off">
        <select name="status">
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            <option value="all" @selected($status === 'all')>All</option>
        </select>
        @foreach(['city' => 'All cities', 'industry' => 'All industries'] as $field => $any)
            <select name="{{ $field }}" aria-label="{{ ucfirst($field) }}">
                <option value="">{{ $any }}</option>
                @foreach($filterValues[$field] as $value)<option value="{{ $value }}" @selected($filters[$field] === $value)>{{ $value }}</option>@endforeach
            </select>
        @endforeach
        <noscript><button class="btn" type="submit">Search</button></noscript>
    </form>

<div data-region="results">
    <x-grid-skeleton :total="$companies->count()" />
    <table class="list" data-grid>
        <tr><th>Code</th><th data-flex="2.4">Company name</th><th>Industry</th><th>City</th><th>Contacts</th><th>Tickets</th><th>Status</th></tr>
        @forelse($companies as $c)
            <tr @class(['row-new' => $highlight === $c->company_id]) id="company-{{ $c->company_id }}">
                <td><span class="cl-code">{{ $c->company_code }}</span></td>
                <td>
                    <div class="cl-name">
                        @include('partials.company-logo', ['company' => $c, 'class' => 'cl-ava'])
                        <span style="min-width:0"><a href="{{ route('companies.show', $c) }}">{{ $c->name }}</a>@if($highlight === $c->company_id) <span class="pill green">New</span>@endif
                            @if($c->email)<small>{{ $c->email }}</small>@endif</span>
                        @include('partials.pin-button', ['type' => 'company', 'id' => $c->company_id])
                    </div>
                </td>
                <td>{{ $c->industry }}</td>
                <td>{{ $c->city }}</td>
                <td>{{ $c->contacts_count }}</td>
                <td title="Open {{ $c->new_tickets_count }} · Working {{ $c->working_tickets_count }} · Waiting {{ $c->waiting_tickets_count }} · Resolved {{ $c->tickets_count - $c->open_tickets_count }}">{{ $c->tickets_count }}</td>
                <td><span class="pill {{ $c->is_active ? 'st-resolved' : 'late' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No companies found.</td></tr>
        @endforelse
    </table>
    {{ $companies->links('partials.pager') }}
</div>
</div>

@if($isAdmin)
    <x-modal id="company-modal" marker="company" title="New company" :action="route('companies.store')" submit="Create company"
             note="The company code (CMP001, CMP002...) is generated automatically." :open="request()->boolean('new')">
        @include('companies._fields', ['company' => new \App\Models\Company])
    </x-modal>
@endif
@endsection
