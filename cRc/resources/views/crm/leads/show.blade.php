@extends('layouts.app')
@section('title', $lead->name)
@php($canLog = auth()->user()->can('logActivity', $lead))
@php($tz = \App\Support\UserTime::zone(request()))

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
@include('crm.leads._cards', ['current' => $lead->isConverted() ? 'converted' : $lead->status])
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem">
        <h2 style="margin:0">{{ $lead->name }} <span class="pill lead-{{ $lead->status }}">{{ \App\Models\CrmLead::statusLabel($lead->status) }}</span>@if($lead->isConverted()) <span class="pill lead-converted">Converted</span>@endif @unless($lead->is_active) <span class="tag off">Inactive</span>@endunless</h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            @if($canLog)<a class="btn" id="log-activity-link" data-modal="activity-modal" href="{{ route('crm.leads.show', $lead) }}#log">+ Log activity</a>@endif
            @can('convert', $lead)<a class="btn" id="convert-lead-link" data-modal="convert-modal" href="{{ route('crm.leads.show', $lead) }}#convert">Convert</a>@endcan
            @can('update', $lead)<a class="btn outline" data-modal="lead-edit-{{ $lead->crm_lead_id }}" href="{{ route('crm.leads.edit', $lead) }}">Edit</a>@endcan
        </div>
    </div>
    @include('partials.flash')
    @if($lead->isConverted())
        <p class="muted" style="margin:.4rem 0 0">Converted {{ \App\Support\UserTime::local($lead->converted_at, $tz)->format('d M Y') }}: it is final and read-only.
            @if($lead->convertedAccount) Account <a href="{{ route('crm.accounts.show', $lead->convertedAccount) }}">{{ $lead->convertedAccount->name }}</a>.@endif
            @if($lead->convertedContact) Contact <a href="{{ route('crm.contacts.show', $lead->convertedContact) }}">{{ $lead->convertedContact->name }}</a>.@endif
            @if($lead->convertedDeal) Deal <a href="{{ route('crm.deals.show', $lead->convertedDeal) }}">{{ $lead->convertedDeal->name }}</a>.@endif
        </p>
    @elseif($lead->isClosed())<p class="muted" style="margin:.4rem 0 0">This lead is {{ strtolower(\App\Models\CrmLead::statusLabel($lead->status)) }}: it is final and read-only.</p>
    @elseif($lead->status !== 'qualified')<p class="muted" style="margin:.4rem 0 0">Once this lead is qualified it can be converted into an account, a contact and a deal.</p>@endif

    <div data-region="details">
        <x-grid-skeleton :total="8" :page-size="8" />
        <table class="list" data-grid data-page-size="8">
            <tr><th data-nosort>Detail</th><th data-nosort data-flex="4">Value</th></tr>
            <tr><td>Company</td><td>{{ $lead->company_name ?: '—' }}</td></tr>
            <tr><td>Email</td><td>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else — @endif</td></tr>
            <tr><td>Phone</td><td>@if($lead->phone)<a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a>@else — @endif</td></tr>
            <tr><td>Source</td><td>{{ $lead->source?->name ?? '—' }}</td></tr>
            <tr><td>Campaign</td><td>@if($lead->campaign)<a href="{{ route('crm.campaigns.show', $lead->campaign) }}">{{ $lead->campaign->name }}</a>@else — @endif</td></tr>
            <tr><td>Score</td><td>{{ $lead->score }} / 100</td></tr>
            <tr><td>Owner</td><td>{{ $lead->owner?->full_name }}</td></tr>
            <tr><td>Added</td><td>{{ $lead->created_at?->format('d M Y') }}</td></tr>
        </table>
    </div>
</div>

<div class="card" id="log">
    <h3 style="margin-top:0">Activities</h3>
    @if(in_array('lost', \App\Models\CrmLead::NEEDS_ACTIVITY, true) && ! $lead->isClosed() && $activities->isEmpty())
        <p class="muted" style="margin-top:0">Log at least one activity before this lead can be marked as lost.</p>
    @endif
    <div data-region="activities">
        <x-grid-skeleton :total="$activities->count()" :page-size="6" />
        <table class="list" data-grid data-page-size="6">
            <tr><th>When</th><th>Kind</th><th data-flex="4" data-nosort>What happened</th><th>By</th></tr>
            @forelse($activities as $a)
                <tr>
                    <td class="nw">{{ \App\Support\UserTime::local($a->occurred_at ?? $a->due_at, $tz)->format('d M Y, H:i') }}</td>
                    <td><span class="pill">{{ ucfirst($a->kind) }}</span></td>
                    <td><span style="white-space:pre-wrap">{{ $a->title ? $a->title.($a->body ? ': ' : '') : '' }}{{ $a->body }}</span></td>
                    <td>{{ $a->user?->full_name }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No activities yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

@if($canLog)
    <x-modal id="activity-modal" marker="lead-activity" title="Log activity" :action="route('crm.leads.activities.store', $lead)" submit="Log activity"
             note="What was done with this lead. Activities cannot be edited or deleted later.">
        @php($active = old('_modal') === 'lead-activity')
        <label>Kind *</label>
        <select name="kind" required>
            @foreach($kinds as $k)<option value="{{ $k }}" @selected(($active ? old('kind') : 'call') === $k)>{{ ucfirst($k) }}</option>@endforeach
        </select>
        @if($active && $errors->has('kind'))<div class="error">{{ $errors->first('kind') }}</div>@endif

        <label>What happened *</label>
        <textarea name="body" rows="4" required maxlength="2000">{{ $active ? old('body') : '' }}</textarea>
        @if($active && $errors->has('body'))<div class="error">{{ $errors->first('body') }}</div>@endif

        <label>When (leave empty for now)</label>
        <input type="datetime-local" name="occurred_at" value="{{ $active ? old('occurred_at') : '' }}">
        @if($active && $errors->has('occurred_at'))<div class="error">{{ $errors->first('occurred_at') }}</div>@endif
    </x-modal>
@endif

@can('convert', $lead)
    <x-modal id="convert-modal" marker="lead-convert" title="Convert lead" :action="route('crm.leads.convert', $lead)" submit="Convert"
             note="The lead becomes a contact at an account, and optionally a deal. This cannot be undone.">
        @php($cv = old('_modal') === 'lead-convert')
        @php($co = fn ($k, $d = '') => $cv ? old($k, $d) : $d)
        @php($ce = fn ($k) => $cv ? $errors->first($k) : '')
        <label>Account *</label>
        <select name="account_mode">
            <option value="new" @selected($co('account_mode', 'new') === 'new')>New account</option>
            <option value="existing" @selected($co('account_mode') === 'existing') @disabled($convertAccounts->isEmpty())>Existing account</option>
        </select>
        <label>New account name</label>
        <input name="account_name" value="{{ $co('account_name', $lead->company_name ?: $lead->name) }}" maxlength="150">
        @if($ce('account_name'))<div class="error">{{ $ce('account_name') }}</div>@endif
        <label>Or an existing account</label>
        <select name="crm_account_id">
            <option value="">Choose…</option>
            @foreach($convertAccounts as $a)<option value="{{ $a->crm_account_id }}" @selected((string) $co('crm_account_id') === (string) $a->crm_account_id)>{{ $a->name }}</option>@endforeach
        </select>
        @if($ce('crm_account_id'))<div class="error">{{ $ce('crm_account_id') }}</div>@endif

        <label>Contact name *</label>
        <input name="contact_name" value="{{ $co('contact_name', $lead->name) }}" required maxlength="120">
        @if($ce('contact_name'))<div class="error">{{ $ce('contact_name') }}</div>@endif
        <label>Contact email</label>
        <input name="contact_email" type="email" value="{{ $co('contact_email', $lead->email) }}" maxlength="190">
        @if($ce('contact_email'))<div class="error">{{ $ce('contact_email') }}</div>@endif
        <label>Contact phone</label>
        <input name="contact_phone" value="{{ $co('contact_phone', $lead->phone) }}" maxlength="30" inputmode="tel">

        <label><input type="checkbox" name="create_deal" value="1" @checked($cv ? old('create_deal') : true)> Also create a deal</label>
        <label>Deal name</label>
        <input name="deal_name" value="{{ $co('deal_name', ($lead->company_name ?: $lead->name).' deal') }}" maxlength="150">
        @if($ce('deal_name'))<div class="error">{{ $ce('deal_name') }}</div>@endif
        <label>Deal amount</label>
        <input name="deal_amount" type="number" min="0" step="0.01" value="{{ $co('deal_amount', 0) }}" inputmode="decimal">
        @if($ce('deal_amount'))<div class="error">{{ $ce('deal_amount') }}</div>@endif
        <label>Expected close</label>
        <input name="deal_expected_close" type="date" value="{{ $co('deal_expected_close') }}">
        @if($ce('lead'))<div class="error">{{ $ce('lead') }}</div>@endif
    </x-modal>
@endcan

@can('update', $lead)
    <x-modal :id="'lead-edit-'.$lead->crm_lead_id" :marker="'lead-edit-'.$lead->crm_lead_id" title="Edit lead" :action="route('crm.leads.update', $lead)" method="PUT" submit="Save changes">
        @include('crm.leads._fields', ['lead' => $lead, 'scope' => 'lead-edit-'.$lead->crm_lead_id])
    </x-modal>
@endcan
@endsection
