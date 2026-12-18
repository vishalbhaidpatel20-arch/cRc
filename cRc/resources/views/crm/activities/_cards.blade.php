{{--
  The status cards of the Tasks, Meetings and Calls lists and of one item's page. Expects $slug (tasks|meetings|calls),
  $counts (CrmActivityRepository::plannedCounts) and $current: open, all, overdue, done or cancelled.
--}}
@include('partials.status-cards', ['cards' => collect([
    ['label' => 'Open', 'key' => 'open', 'tone' => 'blue', 'query' => []],
    ['label' => 'All '.$slug, 'key' => 'all', 'tone' => 'all', 'query' => ['status' => 'all']],
    ['label' => 'Overdue', 'key' => 'overdue', 'tone' => 'red', 'query' => ['due' => 'overdue']],
    ['label' => 'Done', 'key' => 'done', 'tone' => 'green', 'query' => ['status' => 'done']],
    ['label' => 'Cancelled', 'key' => 'cancelled', 'tone' => 'grey', 'query' => ['status' => 'cancelled']],
])->map(fn ($c) => [
    'label' => $c['label'], 'tone' => $c['tone'], 'count' => $counts[$c['key']],
    'url' => route('crm.'.$slug.'.index', $c['query']), 'on' => $current === $c['key'],
])->all()])
