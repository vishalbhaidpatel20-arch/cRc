@extends('layouts.app')
@section('title', 'Owner report')

@push('assets')
@include('partials.grid-assets')
@endpush

@section('content')
<div hidden data-no-footer></div>
<div class="card">
    <h2 style="margin-top:0">Owner report</h2>
    <p class="muted" style="margin-top:0">Active leads per owner by status, and the activities logged on them.{{ auth()->user()->isAdmin() ? '' : ' You see your own numbers only.' }}</p>

    <div data-region="results">
        <x-grid-skeleton :total="$rows->count()" />
        <table class="list" data-grid>
            <tr><th data-flex="2">Owner</th><th>Leads</th>@foreach(\App\Models\CrmLead::STATUSES as $st)<th>{{ \App\Models\CrmLead::statusLabel($st) }}</th>@endforeach<th>Activities</th></tr>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r->owner_name }}</td>
                    <td>{{ $r->total }}</td>
                    @foreach(\App\Models\CrmLead::STATUSES as $st)<td>{{ $r->{$st} }}</td>@endforeach
                    <td>{{ $r->activities }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ 3 + count(\App\Models\CrmLead::STATUSES) }}" class="muted">No leads yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
