{{-- A company's logo, or a coloured initial when it has none. Expects $company and $class (the badge class: cl-ava, co-avatar). --}}
@php($logo = $company->logoUrl())
<span class="{{ $class }} {{ $logo ? 'has-logo' : '' }}" aria-hidden="true">@if($logo)<img src="{{ $logo }}" alt="" loading="lazy">@else{{ strtoupper(mb_substr($company->name, 0, 1)) }}@endif</span>
