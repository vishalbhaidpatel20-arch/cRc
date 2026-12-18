{{--
  Plan / edit a task, meeting or call. Expects $item (a CrmActivity, new or open), $tz, the pickers ($pickLeads,
  $pickAccounts, $pickContacts, $pickDeals) and $formOwners (admins only); $askKind shows a kind picker (the calendar);
  optional $scope. The due time is shown and typed in the user's own clock.
--}}
@php
    $active = ! isset($scope) || old('_modal') === $scope;
    $v = fn ($key, $default = null) => $active ? old($key, $item->{$key} ?? $default) : ($item->{$key} ?? $default);
    $err = fn ($key) => $active ? $errors->first($key) : '';
    $due = $active && old('due_at') ? old('due_at') : ($item->due_at ? \App\Support\UserTime::local($item->due_at, $tz)->format('Y-m-d\TH:i') : ($defaultDue ?? ''));
    $links = [
        'crm_lead_id' => ['Lead', $pickLeads, 'crm_lead_id'],
        'crm_account_id' => ['Account', $pickAccounts, 'crm_account_id'],
        'crm_contact_id' => ['Contact', $pickContacts, 'crm_contact_id'],
        'crm_deal_id' => ['Deal', $pickDeals, 'crm_deal_id'],
    ];
@endphp

@if(! empty($askKind))
    <label>Kind *</label>
    <select name="kind" required>
        @foreach(\App\Models\CrmActivity::PLANNED_KINDS as $k)<option value="{{ $k }}" @selected($v('kind', 'task') === $k)>{{ ucfirst($k) }}</option>@endforeach
    </select>
    @if($err('kind'))<div class="error">{{ $err('kind') }}</div>@endif
@endif

<label>Title *</label>
<input name="title" value="{{ $v('title') }}" required maxlength="200">
@if($err('title'))<div class="error">{{ $err('title') }}</div>@endif

<label>Due *</label>
<input name="due_at" type="datetime-local" value="{{ $due }}" required>
@if($err('due_at'))<div class="error">{{ $err('due_at') }}</div>@endif

<label>Duration (minutes)</label>
<input name="duration_minutes" type="number" min="5" max="1440" value="{{ $v('duration_minutes') }}" inputmode="numeric">
@if($err('duration_minutes'))<div class="error">{{ $err('duration_minutes') }}</div>@endif

<label>Reminder</label>
<select name="remind_minutes">
    <option value="">No reminder</option>
    @foreach(\App\Models\CrmActivity::REMINDERS as $m => $label)<option value="{{ $m }}" @selected((string) $v('remind_minutes') === (string) $m)>{{ $label }}</option>@endforeach
</select>
@if($err('remind_minutes'))<div class="error">{{ $err('remind_minutes') }}</div>@endif

<label>Notes</label>
<textarea name="body" rows="3" maxlength="2000">{{ $v('body') }}</textarea>
@if($err('body'))<div class="error">{{ $err('body') }}</div>@endif

@foreach($links as $field => [$label, $options, $key])
    <label>{{ $label }}</label>
    <select name="{{ $field }}">
        <option value="">None</option>
        @foreach($options as $o)<option value="{{ $o->{$key} }}" @selected((string) $v($field) === (string) $o->{$key})>{{ $o->name }}</option>@endforeach
    </select>
    @if($err($field))<div class="error">{{ $err($field) }}</div>@endif
@endforeach

@if($formOwners->isNotEmpty())
    <label>For</label>
    <select name="user_id">
        @foreach($formOwners as $o)<option value="{{ $o->user_id }}" @selected((int) $v('user_id', auth()->id()) === $o->user_id)>{{ $o->full_name }}</option>@endforeach
    </select>
    @if($err('user_id'))<div class="error">{{ $err('user_id') }}</div>@endif
@endif
<input type="hidden" name="return_to" value="{{ url()->full() }}">
