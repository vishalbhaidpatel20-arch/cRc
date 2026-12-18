{{--
  Lead fields, shared by the pop-ups (create + one edit pop-up per row) and the stand-alone page.
  Expects $lead, $sources, $campaigns and $formOwners (admins only, otherwise empty). Pass $scope (the pop-up's marker) when several
  pop-ups share a page, so typed values and errors from a failed submit only show in the pop-up that was submitted.
--}}
@php($active = ! isset($scope) || old('_modal') === $scope)
@php($val = fn ($key) => $active ? old($key, $lead->{$key}) : $lead->{$key})
@php($err = fn ($key) => $active ? $errors->first($key) : '')

<label>Name *</label>
<input name="name" value="{{ $val('name') }}" required maxlength="120">
@if($err('name'))<div class="error">{{ $err('name') }}</div>@endif

<label>Company</label>
<input name="company_name" value="{{ $val('company_name') }}" maxlength="150">
@if($err('company_name'))<div class="error">{{ $err('company_name') }}</div>@endif

<label>Email</label>
<input name="email" type="email" value="{{ $val('email') }}" maxlength="190">
@if($err('email'))<div class="error">{{ $err('email') }}</div>@endif

<label>Phone</label>
<input name="phone" value="{{ $val('phone') }}" maxlength="30" inputmode="tel">
@if($err('phone'))<div class="error">{{ $err('phone') }}</div>@endif

<label>Source</label>
<select name="crm_source_id">
    <option value="">No source</option>
    @foreach($sources as $s)<option value="{{ $s->crm_source_id }}" @selected((string) $val('crm_source_id') === (string) $s->crm_source_id)>{{ $s->name }}</option>@endforeach
</select>
@if($err('crm_source_id'))<div class="error">{{ $err('crm_source_id') }}</div>@endif

@if(isset($campaigns))
    <label>Campaign</label>
    <select name="crm_campaign_id">
        <option value="">No campaign</option>
        @foreach($campaigns as $c)<option value="{{ $c->crm_campaign_id }}" @selected((string) $val('crm_campaign_id') === (string) $c->crm_campaign_id)>{{ $c->name }}</option>@endforeach
    </select>
    @if($err('crm_campaign_id'))<div class="error">{{ $err('crm_campaign_id') }}</div>@endif
@endif

<label>Score (0 to 100)</label>
<input name="score" type="number" min="0" max="100" value="{{ $val('score') }}" inputmode="numeric">
@if($err('score'))<div class="error">{{ $err('score') }}</div>@endif

@if($lead->exists)
    {{-- Status only moves forward: the current one and the ones after it. --}}
    <label>Status *</label>
    <select name="status">
        @foreach([$lead->status, ...$lead->nextStatuses()] as $st)<option value="{{ $st }}" @selected($val('status') === $st)>{{ \App\Models\CrmLead::statusLabel($st) }}</option>@endforeach
    </select>
    @if($err('status'))<div class="error">{{ $err('status') }}</div>@endif
@endif

@if($formOwners->isNotEmpty())
    <label>Owner</label>
    <select name="owner_id">
        @foreach($formOwners as $o)<option value="{{ $o->user_id }}" @selected((int) $val('owner_id') === $o->user_id)>{{ $o->full_name }}</option>@endforeach
    </select>
    @if($err('owner_id'))<div class="error">{{ $err('owner_id') }}</div>@endif
@endif
