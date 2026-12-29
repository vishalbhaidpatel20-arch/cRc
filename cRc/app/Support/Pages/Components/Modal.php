<?php

foreach (['id', 'marker', 'title', 'action', 'submit' => 'Create', 'note' => null, 'open' => false, 'wide' => false, 'method' => 'POST'] as $name => $default) {
    if (is_string($name) && ! array_key_exists($name, $input)) {
        ${$name} = $default;
    }
}
$marker = $marker ?? $id;
$shouldOpen = $open || ($errors->any() && old('_modal') === $marker);
$isEdit = str_starts_with(strtolower($title), 'edit');
$icons = [
    'ticket' => '<path d="M3 9a2 2 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a2 2 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M13 5v14" stroke-dasharray="2 3"/>',
    'contact' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'user' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6"/>',
    'company' => '<path d="M4 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16M14 9h5a1 1 0 0 1 1 1v11M3 21h18M8 8h2M8 12h2M8 16h2"/>',
    'template' => '<path d="M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM8 8h8M8 12h8M8 16h5"/>',
    'event' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'call' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
    'email' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'new' => '<path d="M12 5v14M5 12h14"/>',
];
$kind = collect(['call', 'email', 'ticket', 'contact', 'user', 'company', 'template', 'event'])->first(fn ($k) => str_contains($marker, $k)) ?? ($isEdit ? 'edit' : 'new');
$props['id'] = $id;
$props['wide'] = $wide ? 'wide' : '';
$props['id2'] = $id;
$props['shouldOpen'] = ($shouldOpen) ? 'data-open' : null;
$props['action'] = $action;
$props['csrf_token'] = csrf_token();
$props['showMethod'] = (bool) (strtoupper($method) !== 'POST');
if ($props['showMethod']) {
    $props['method'] = $method;
}
$props['marker'] = $marker;
$props['kind'] = $icons[$kind];
$props['id3'] = $id;
$props['title'] = $title;
$props['note'] = $note ?? ($isEdit ? 'Update the details, then save.' : 'Fill in the details below. Fields marked * are required.');
$props['submit'] = $submit;
