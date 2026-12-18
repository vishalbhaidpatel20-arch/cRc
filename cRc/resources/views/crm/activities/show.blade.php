@extends('layouts.app')
@section('title', $item->title)
@php
    $local = fn ($utc, $format = 'd M Y, H:i') => $utc ? \App\Support\UserTime::local($utc, $tz)->format($format) : null;
    $label = ucfirst($slug);
    $state = $item->isOverdue() ? 'overdue' : $item->status;
    $list = fn (array $q = []) => route('crm.'.$slug.'.index', $q);
    // What it is about, most specific first, as [type, name, url].
    $about = collect([
        $item->deal ? ['Deal', $item->deal->name, route('crm.deals.show', $item->deal)] : null,
        $item->contact ? ['Contact', $item->contact->name, route('crm.contacts.show', $item->contact)] : null,
        $item->account ? ['Account', $item->account->name, route('crm.accounts.show', $item->account)] : null,
        $item->lead ? ['Lead', $item->lead->name, route('crm.leads.show', $item->lead)] : null,
    ])->filter()->values();
    $reminder = $item->remind_minutes === null ? 'None' : (\App\Models\CrmActivity::REMINDERS[$item->remind_minutes] ?? $item->remind_minutes.' minutes before');
@endphp

@push('assets')
@include('partials.grid-assets')
@endpush
@include('crm._styles')

@section('content')
@include('crm.activities._cards', ['current' => $state])
@include('partials.flash')

<article class="crm-sheet">
    <div class="crm-sheet-top">
        <div class="crm-trail"><a href="{{ $list() }}">{{ $label }}</a><i>›</i>Details</div>
        <div class="crm-actions">
            @can('update', $item)
                <a class="btn" href="{{ route('crm.activities.show', $item) }}#finish" data-modal="finish-{{ $item->crm_activity_id }}">✓ Finish</a>
                <a class="btn outline" href="{{ route('crm.activities.show', $item) }}#edit" data-modal="plan-edit-{{ $item->crm_activity_id }}">Edit</a>
            @endcan
        </div>
    </div>

    <div class="crm-hero">
        @include('crm._avatar', ['name' => $item->title, 'tone' => ['open' => 'blue', 'overdue' => 'red', 'done' => 'green', 'cancelled' => 'grey'][$state]])
        <div style="min-width:0">
            <h2>{{ $item->title }}</h2>
            <div class="crm-sub">
                <span class="pill">{{ ucfirst($item->kind) }}</span>
                <span class="pill act-{{ $state }}">{{ \App\Models\CrmActivity::label($state) }}</span>
                @if($item->outcome)<span class="muted">{{ \App\Models\CrmActivity::label($item->outcome) }}</span>@endif
            </div>
        </div>
    </div>

    <div class="crm-keys">
        <div class="crm-key"><span>Status</span><span>{{ \App\Models\CrmActivity::label($state) }}</span></div>
        <div class="crm-key"><span>Due</span><span>@if($state === 'overdue')<span class="overdue">{{ $local($item->due_at) }}</span>@else{{ $local($item->due_at) }}@endif</span></div>
        <div class="crm-key"><span>About</span><span>@if($about->isNotEmpty())<a href="{{ $about[0][2] }}">{{ $about[0][1] }}</a>@else — @endif</span></div>
    </div>

    <div class="crm-tabs">
        @include('crm._tabs', ['name' => 'activity-tab', 'tabs' => ['overview' => 'Overview', 'other' => 'Linked records & history']])

        <section class="crm-panel" aria-label="Overview">
            <dl class="crm-kv">
                <div><dt>Type</dt><dd>{{ ucfirst($item->kind) }}</dd></div>
                <div><dt>Assigned to</dt><dd>{{ $item->user?->full_name }}</dd></div>
                <div><dt>Due</dt><dd>{{ $local($item->due_at) }}</dd></div>
                <div><dt>Reminder</dt><dd>{{ $reminder }}</dd></div>
                @if($item->kind !== 'task')<div><dt>Duration</dt><dd>{{ $item->duration_minutes ? $item->duration_minutes.' minutes' : '—' }}</dd></div>@endif
                @if($item->kind === 'call')<div><dt>Call outcome</dt><dd>{{ $item->outcome ? \App\Models\CrmActivity::label($item->outcome) : '—' }}</dd></div>@endif
                <div class="wide"><dt>Notes</dt><dd>
                    @if($item->body)<div class="crm-note">{{ $item->body }}</div>@else<span class="muted">No notes.</span>@endif
                    @can('update', $item)<div class="crm-note-meta"><a href="#edit" data-modal="plan-edit-{{ $item->crm_activity_id }}">Edit notes</a></div>@endcan
                </dd></div>
            </dl>

            <h3 class="crm-section">Record info</h3>
            <dl class="crm-kv">
                <div><dt>Created at</dt><dd>{{ $item->created_at?->format('d M Y, H:i') }}</dd></div>
                <div><dt>{{ $item->status === 'cancelled' ? 'Cancelled at' : 'Done at' }}</dt><dd>{{ $item->isOpen() ? '—' : $local($item->occurred_at) }}</dd></div>
                <div><dt>Reminder sent</dt><dd>{{ $item->reminded_at ? $local($item->reminded_at) : 'Not yet' }}</dd></div>
                <div><dt>Can change</dt><dd>{{ $item->isOpen() ? 'Yes, while open' : 'No: finished items are final' }}</dd></div>
            </dl>
        </section>

        <section class="crm-panel" aria-label="Linked records and history">
            <dl class="crm-kv">
                @forelse($about as [$type, $name, $url])
                    <div><dt>{{ $type }}</dt><dd><a href="{{ $url }}">{{ $name }}</a></dd></div>
                @empty
                    <div class="wide"><dd class="muted">Not linked to any lead, account, contact or deal.</dd></div>
                @endforelse
            </dl>
            <p class="muted" style="margin-bottom:0">It is also on the <a href="{{ route('crm.calendar.index', ['day' => \App\Support\UserTime::local($item->due_at, $tz)->format('Y-m-d')]) }}">CRM calendar</a> for that day.</p>
        </section>
    </div>
</article>

@can('update', $item)
    <x-modal :id="'plan-edit-'.$item->crm_activity_id" :marker="'event-edit-'.$item->crm_activity_id" :title="'Edit '.$kind" :action="route('crm.activities.update', $item)" method="PUT" submit="Save changes">
        @include('crm.activities._plan-fields', ['scope' => 'event-edit-'.$item->crm_activity_id])
    </x-modal>
    @include('crm.activities._finish')
@endcan
@endsection
