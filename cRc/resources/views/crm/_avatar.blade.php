{{-- Initials in a coloured circle. Expects $name; $tone is optional (a t-* colour, default violet). --}}
@php($initials = collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
<span class="crm-ava t-{{ $tone ?? 'violet' }}" aria-hidden="true">{{ $initials ?: '?' }}</span>
