<?php

use App\Models\MessageTemplate;
use Illuminate\Support\Arr;

$isAdmin = auth()->user()->isAdmin();
$highlight = session('highlight');
$props['title'] = 'Templates';
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['templatesCreateUrl'] = route('templates.create');
}
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['showIsAdmin2'] = (bool) ($isAdmin);
if ($props['showIsAdmin2']) {
    $props['placeholders'] = [];
    foreach (MessageTemplate::PLACEHOLDERS as $key => $desc) {
        $item1 = [];
        $item1['desc'] = $desc;
        $item1['key'] = MessageTemplate::token($key);
        $props['placeholders'][] = $item1;
    }
}
$props['channels'] = [];
foreach (MessageTemplate::CHANNELS as $ch) {
    $item1 = [];
    $item1['ch'] = $ch;
    $item1['selected'] = (bool) (request('channel') === $ch);
    $item1['ch2'] = $ch;
    $props['channels'][] = $item1;
}
$props['categories'] = [];
foreach (MessageTemplate::CATEGORIES as $c) {
    $item1 = [];
    $item1['c'] = $c;
    $item1['selected2'] = (bool) (request('category') === $c);
    $item1['c2'] = str_replace('_', ' ', $c);
    $props['categories'][] = $item1;
}
$props['showIsAdmin3'] = (bool) ($isAdmin);
if ($props['showIsAdmin3']) {
    $props['selected'] = (bool) ($status === 'active');
    $props['selected2'] = (bool) ($status === 'inactive');
    $props['selected3'] = (bool) ($status === 'all');
}
$props['showIsAdmin4'] = (bool) ($isAdmin);
$props['templatesRows'] = [];
foreach ($templates as $t) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $t->template_id]);
    $item1['template_id'] = $t->template_id;
    $item1['name'] = $t->name;
    $item1['showHighlight'] = (bool) ($highlight === $t->template_id);
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'template', 'id' => $t->template_id]) + get_defined_vars());
    $item1['category'] = str_replace('_', ' ', $t->category);
    $item1['channel'] = $t->channel;
    $item1['showSubject'] = (bool) ($t->subject);
    if ($item1['showSubject']) {
        $item1['subject'] = $t->subject;
    }
    $item1['body'] = $t->body;
    $item1['showIsAdmin'] = (bool) ($isAdmin);
    if ($item1['showIsAdmin']) {
        $item1['is_active'] = $t->is_active ? 'on' : 'off';
        $item1['is_active2'] = $t->is_active ? 'Active' : 'Inactive';
        $item1['templatesEditUrl'] = route('templates.edit', $t);
        $item1['template_id2'] = $t->template_id;
        $item1['templatesActiveUrl'] = route('templates.active', $t);
        $item1['csrf_token'] = csrf_token();
        $item1['is_active3'] = $t->is_active ? 'Deactivate' : 'Activate';
    }
    $props['templatesRows'][] = $item1;
}
if (! $props['templatesRows']) {
    $props['isAdmin'] = $isAdmin ? 6 : 4;
}
$props['showIsAdmin5'] = (bool) ($isAdmin);
if ($props['showIsAdmin5']) {
    $props['templatesRows2'] = [];
    foreach ($templates as $t) {
        $item1 = [];
        $item1['modal'] = self::data('components.modal', (['id' => 'template-edit-'.$t->template_id, 'marker' => 'template-edit-'.$t->template_id, 'title' => 'Edit template', 'action' => route('templates.update', $t), 'method' => 'PUT', 'submit' => 'Save changes', 'wide' => true]));
        $item1['fields'] = self::data('templates._fields', (['template' => $t, 'scope' => 'template-edit-'.$t->template_id]) + get_defined_vars());
        $props['templatesRows2'][] = $item1;
    }
}
$props['pager'] = self::data('partials.pager', (['paginator' => $templates]) + get_defined_vars());
$props['showIsAdmin6'] = (bool) ($isAdmin);
if ($props['showIsAdmin6']) {
    $props['modal'] = self::data('components.modal', (['id' => 'template-modal', 'marker' => 'template-new', 'title' => 'New template', 'action' => route('templates.store'), 'submit' => 'Create template', 'wide' => true, 'note' => 'Placeholders: '.implode(', ', array_map(fn ($k) => MessageTemplate::token($k), array_keys(MessageTemplate::PLACEHOLDERS))), 'open' => request()->boolean('new')]));
    $props['fields'] = self::data('templates._fields', (['template' => new MessageTemplate(['category' => 'general', 'channel' => 'email']), 'scope' => 'template-new']) + get_defined_vars());
}
