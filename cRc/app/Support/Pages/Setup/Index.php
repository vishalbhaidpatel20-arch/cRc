<?php

$props['title'] = 'Setup';
$icons = [
    'general' => '<rect x="4" y="3" width="10" height="18" rx="1"/><path d="M14 9h5a1 1 0 0 1 1 1v11h-6"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/>',
    'security' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    'channels' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l1.9-5.4A8.5 8.5 0 1 1 21 11.5z"/>',
    'custom' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    'automation' => '<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M3 9h18"/><circle cx="16" cy="14" r="2"/><path d="M7 13h4"/>',
    'data' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
    'reports' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    'market' => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v8h14v-8"/>',
    'developer' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
];
$props['groupsRows'] = [];
foreach ($groups as $g) {
    $item1 = [];
    $item1['icon'] = $icons[$g['icon']];
    $item1['title'] = $g['title'];
    $item1['itemsRows'] = [];
    foreach ($g['items'] as $it) {
        $item2 = [];
        $item2['label'] = strtolower($g['title'].' '.$it['label']);
        $item2['showUrl'] = (bool) ($it['url']);
        if ($item2['showUrl']) {
            $item2['url'] = $it['url'];
            $item2['label2'] = $it['label'];
        } else {
            $item2['label3'] = $it['label'];
            $item2['label4'] = $it['label'];
            $item2['showNew'] = (bool) (! empty($it['new']));
        }
        $item1['itemsRows'][] = $item2;
    }
    $props['groupsRows'][] = $item1;
}
