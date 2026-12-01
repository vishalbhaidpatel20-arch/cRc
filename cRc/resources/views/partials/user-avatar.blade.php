{{-- A staff member's photo, or their initials. Expects $user and $class. --}}
@php($photo = $user->photoUrl())
<span class="{{ $class }} {{ $photo ? 'has-photo' : '' }}" aria-hidden="true">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $user->initials() }}@endif</span>
