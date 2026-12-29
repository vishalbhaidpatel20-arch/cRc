<?php

$props['statusCards'] = self::data('partials.status-cards', (['cards' => collect([
    ['label' => 'Open', 'key' => 'open', 'tone' => 'blue', 'query' => []],
    ['label' => 'All '.$slug, 'key' => 'all', 'tone' => 'all', 'query' => ['status' => 'all']],
    ['label' => 'Overdue', 'key' => 'overdue', 'tone' => 'red', 'query' => ['due' => 'overdue']],
    ['label' => 'Done', 'key' => 'done', 'tone' => 'green', 'query' => ['status' => 'done']],
    ['label' => 'Cancelled', 'key' => 'cancelled', 'tone' => 'grey', 'query' => ['status' => 'cancelled']],
])->map(fn ($c) => [
    'label' => $c['label'], 'tone' => $c['tone'], 'count' => $counts[$c['key']],
    'url' => route('crm.'.$slug.'.index', $c['query']), 'on' => $current === $c['key'],
])->all()]) + get_defined_vars());
