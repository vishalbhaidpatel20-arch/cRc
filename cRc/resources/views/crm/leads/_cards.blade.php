{{--
  The lead status cards (list and lead page). Expects $counts (CrmLeadRepository::statusCounts) and $current: the card in
  use, one of '' (all), new, contacted, qualified, converted, lost.
--}}
@include('partials.status-cards', ['cards' => collect([
    ['label' => 'All leads', 'key' => '', 'tone' => 'all', 'count' => $counts['all']],
    ['label' => 'New', 'key' => 'new', 'tone' => 'new', 'count' => $counts['new']],
    ['label' => 'Contacted', 'key' => 'contacted', 'tone' => 'amber', 'count' => $counts['contacted']],
    ['label' => 'Qualified', 'key' => 'qualified', 'tone' => 'green', 'count' => $counts['qualified']],
    ['label' => 'Converted', 'key' => 'converted', 'tone' => 'violet', 'count' => $counts['converted']],
    ['label' => 'Lost', 'key' => 'lost', 'tone' => 'red', 'count' => $counts['lost']],
])->map(fn ($c) => $c + [
    'url' => route('crm.leads.index', $c['key'] === '' ? [] : ['lead_status' => $c['key']]),
    'on' => $current === $c['key'],
])->all()])
