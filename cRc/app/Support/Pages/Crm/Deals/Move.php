<?php

use App\Models\CrmDeal;

$props['canDeal'] = (bool) (auth()->user()->can('update', $deal));
if ($props['canDeal']) {
    $props['nextStagesRows'] = [];
    foreach ($deal->nextStages() as $next) {
        $item1 = [];
        $item1['showNext'] = (bool) ($next === 'lost');
        if ($item1['showNext']) {
            $item1['crmDealsStageUrl'] = route('crm.deals.stage', $deal);
            $item1['csrf_token'] = csrf_token();
        } else {
            $item1['crmDealsStageUrl2'] = route('crm.deals.stage', $deal);
            $item1['csrf_token2'] = csrf_token();
            $item1['next'] = $next;
            $item1['next2'] = $next === 'won' ? '' : 'outline';
            $item1['next3'] = $next === 'won' ? 'Won' : '→ '.CrmDeal::stageLabel($next);
        }
        $props['nextStagesRows'][] = $item1;
    }
}
