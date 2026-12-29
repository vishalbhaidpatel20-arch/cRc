<?php

$initials = collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
$props['tone'] = $tone ?? 'violet';
$props['initials'] = $initials ?: '?';
