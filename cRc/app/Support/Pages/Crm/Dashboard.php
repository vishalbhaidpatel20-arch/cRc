<?php

use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Support\UserTime;
use Illuminate\Support\Str;

$money = fn ($amount) => '₹'.number_format($amount, fmod((float) $amount, 1.0) === 0.0 ? 0 : 2);
$props['title'] = 'CRM dashboard';
$props['full_name'] = auth()->user()->full_name;
$props['before'] = Str::before($props['full_name'], ' ');
$stages = collect($pipeline['stages']);
$total = $sources->sum('total');
$props['kpisRows'] = [
    ['label' => 'Leads', 'value' => $total, 'hint' => 'Active leads', 'tone' => '#5B4BDB'],
    ['label' => 'Open deals', 'value' => $stages->sum('count'), 'hint' => 'Across all open stages', 'tone' => '#1d6fc4'],
    ['label' => 'Pipeline value', 'value' => $money($stages->sum('amount')), 'hint' => $money($stages->sum('weighted')).' weighted by chance to close', 'tone' => '#0b7a4b'],
    ['label' => 'Win rate', 'value' => $pipeline['win_rate'] === null ? '—' : $pipeline['win_rate'].'%',
        'hint' => $pipeline['win_rate'] === null ? 'Available after the first deal closes' : $pipeline['won'].' won of '.($pipeline['won'] + $pipeline['lost']).' closed deals', 'tone' => '#97630c'],
];
$colors = ['#5B4BDB', '#2875a8', '#087d66', '#b25a17', '#a0357b'];
$max = max(1, $stages->max('count'));
$props['funnelRows'] = [];
foreach ($stages as $stage => $row) {
    $props['funnelRows'][] = ['label2' => CrmDeal::stageLabel($stage), 'count' => $row['count'], 'amount' => $money($row['amount']),
        'funnelMax' => round(100 * $row['count'] / $max), 'color' => $colors[count($props['funnelRows'])]];
}

$props['value'] = $total;
$props['sourcesRows'] = [];
$segments = [];
$count = 0;
foreach ($sources as $i => $source) {
    $color = $colors[$i % count($colors)];
    $start = 100 * $count / $total;
    $count += $source->total;
    $segments[] = $color.' '.$start.'% '.(100 * $count / $total).'%';
    $props['sourcesRows'][] = ['color2' => $color, 'label3' => $source->name ?? 'No source recorded', 'srcTotal' => round(100 * $source->total / $total)];
}
$props['ring'] = $segments ? implode(',', $segments) : '#eef0f3 0% 100%';
$props['leadsRows'] = [];
foreach ($leads as $lead) {
    $props['leadsRows'][] = [
        'name' => Str::upper(Str::substr($lead->name, 0, 1)), 'name2' => $lead->name, 'company' => $lead->company_name,
        'source' => $lead->source?->name ?? '—', 'status' => $lead->status, 'status2' => CrmLead::statusLabel($lead->status),
        'score' => $lead->score, 'added' => UserTime::local($lead->created_at, $zone)->format('j M Y'),
    ];
}
$props['dealsRows'] = [];
foreach ($deals as $deal) {
    $props['dealsRows'][] = ['name3' => $deal->name, 'company2' => $deal->account?->name, 'amount2' => $money($deal->amount),
        'stage' => CrmDeal::stageLabel($deal->stage), 'close' => $deal->expected_close?->format('j M Y'), 'chance' => $deal->chance];
}
$props['meetings'] = $agenda->where('kind', 'meeting')->count();
$props['calls'] = $agenda->where('kind', 'call')->count();
$props['tasks'] = $agenda->where('kind', 'task')->count();
$props['agendaRows'] = $agenda->map(fn ($item) => [
    'time' => UserTime::local($item->due_at, $zone)->format('H:i'), 'kind' => ucfirst($item->kind),
    'title' => $item->title, 'note' => $item->relatedName(), 'color3' => $colors[0],
])->values();
$props['campaignsRows'] = [];
foreach ($campaigns as $campaign) {
    $props['campaignsRows'][] = ['name' => $campaign->name, 'channel' => ucfirst($campaign->channel),
        'members' => $campaign->members_count, 'responses' => $campaign->responded_count];
}
