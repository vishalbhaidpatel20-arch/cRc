@extends('layouts.app')
@section('title', $record->name)

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
<div class="card">
    <div class="crm-head">
        <h2>{{ $record->name }} <span class="pill deal-{{ $record->stage }}">{{ \App\Models\CrmDeal::stageLabel($record->stage) }}</span> @unless($record->is_active)<span class="tag off">Inactive</span>@endunless</h2>
        <div class="crm-actions">
            @include('crm.deals._move', ['deal' => $record])
            @can('update', $record)<a class="btn outline" data-modal="deal-edit" href="{{ route('crm.deals.edit', $record) }}">Edit</a>@endcan
            @include('crm._toggle', ['route' => 'crm.deals.active'])
        </div>
    </div>
    @include('partials.flash')
    @if($errors->has('stage') || $errors->has('lost_reason'))<div class="error">{{ $errors->first('stage') ?: $errors->first('lost_reason') }}</div>@endif
    @if($record->isClosed())<p class="muted" style="margin:.4rem 0 0">This deal is {{ strtolower(\App\Models\CrmDeal::stageLabel($record->stage)) }}: it is final and read-only.</p>@endif
    @include('crm._details', ['rows' => [
        'Account' => $record->account ? new \Illuminate\Support\HtmlString('<a href="'.e(route('crm.accounts.show', $record->account)).'">'.e($record->account->name).'</a>') : null,
        'Contact' => $record->contact ? new \Illuminate\Support\HtmlString('<a href="'.e(route('crm.contacts.show', $record->contact)).'">'.e($record->contact->name).'</a>') : null,
        'Amount' => number_format((float) $record->amount, 2),
        'Chance' => $record->chance.'%',
        'Weighted amount' => number_format($record->weightedAmount(), 2),
        'Expected close' => $record->expected_close?->format('d M Y'),
        'Closed' => $record->closed_at ? \App\Support\UserTime::local($record->closed_at, \App\Support\UserTime::zone(request()))->format('d M Y') : null,
        'Lost reason' => $record->lost_reason,
        'From lead' => $record->lead ? new \Illuminate\Support\HtmlString('<a href="'.e(route('crm.leads.show', $record->lead)).'">'.e($record->lead->name).'</a>') : null,
        'Owner' => $record->owner?->full_name,
    ]])
</div>

<div class="card">
    <h3 style="margin-top:0">Stage history</h3>
    <div data-region="history">
        <x-grid-skeleton :total="$history->count()" :page-size="6" />
        <table class="list" data-grid data-page-size="6">
            <tr><th>When</th><th>From</th><th>To</th><th>By</th></tr>
            @foreach($history as $h)
                <tr>
                    <td class="nw">{{ \App\Support\UserTime::local($h->changed_at, \App\Support\UserTime::zone(request()))->format('d M Y, H:i') }}</td>
                    <td>{{ $h->from_stage ? \App\Models\CrmDeal::stageLabel($h->from_stage) : 'Created' }}</td>
                    <td><span class="pill deal-{{ $h->to_stage }}">{{ \App\Models\CrmDeal::stageLabel($h->to_stage) }}</span></td>
                    <td>{{ $h->user?->full_name }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</div>

@include('crm._activities')

@can('update', $record)
    <x-modal id="deal-edit" marker="deal-edit" title="Edit deal" :action="route('crm.deals.update', $record)" method="PUT" submit="Save changes">
        @include('crm.deals._fields', ['scope' => 'deal-edit'])
    </x-modal>
@endcan
@endsection
