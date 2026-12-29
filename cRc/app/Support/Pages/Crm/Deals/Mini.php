<?php

use App\Models\CrmDeal;

$props['dealsRows'] = [];
foreach ($deals as $d) {
    $item1 = [];
    $item1['crmDealsShowUrl'] = route('crm.deals.show', $d);
    $item1['name'] = $d->name;
    $item1['stage'] = $d->stage;
    $item1['stage2'] = CrmDeal::stageLabel($d->stage);
    $item1['amount'] = number_format((float) $d->amount, 2);
    $item1['formattedDate'] = $d->expected_close?->format('d M Y');
    $props['dealsRows'][] = $item1;
}
