<?php

use App\Models\CrmDeal;

$props['stagesRows'] = [];
foreach ($pipeline['stages'] as $stage => $p) {
    $item1 = [];
    $item1['stage'] = CrmDeal::stageLabel($stage);
    $item1['count'] = $p['count'];
    $item1['amount'] = number_format($p['amount'], 0);
    $item1['weighted'] = number_format($p['weighted'], 0);
    $props['stagesRows'][] = $item1;
}
$props['won'] = $pipeline['won'];
$props['lost'] = $pipeline['lost'];
$props['win_rate'] = $pipeline['win_rate'] === null ? '—' : $pipeline['win_rate'].'%';
