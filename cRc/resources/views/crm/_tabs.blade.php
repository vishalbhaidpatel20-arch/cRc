{{--
  Tab strip for a detail sheet (no JavaScript: radio buttons + CSS in crm/_styles). Expects $tabs [key => label] and $name
  (unique per page); ?tab=key opens that tab. Put one <section class="crm-panel"> per tab right after this include,
  in the same order, inside the same <div class="crm-tabs">.
--}}
@php($current = array_key_exists(request('tab'), $tabs) ? request('tab') : array_key_first($tabs))
@foreach($tabs as $key => $label)
    <input type="radio" name="{{ $name }}" id="{{ $name }}-{{ $key }}" value="{{ $key }}" @checked($current === $key)>
@endforeach
<div class="crm-tablist" role="presentation">
    @foreach($tabs as $key => $label)<label for="{{ $name }}-{{ $key }}">{{ $label }}</label>@endforeach
</div>
