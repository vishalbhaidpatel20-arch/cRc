<?php

use App\Models\CrmDeal;

$props['title'] = 'Pipeline board';
$props['crmDealsIndexUrl'] = route('crm.deals.index');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['showAny'] = (bool) ($errors->any());
if ($props['showAny']) {
    $props['first'] = $errors->first();
}
$props['pipeline'] = self::data('crm.deals._pipeline', get_defined_vars());
$props['columnsRows'] = [];
foreach ($columns as $stage => $deals) {
    $item1 = [];
    $item1['stage'] = CrmDeal::stageLabel($stage);
    $item1['stage2'] = CrmDeal::stageLabel($stage);
    $item1['count'] = $deals->count();
    $item1['dealsRows'] = [];
    foreach ($deals as $d) {
        $item2 = [];
        $item2['crm_deal_id'] = $d->crm_deal_id;
        $item2['crmDealsShowUrl'] = route('crm.deals.show', $d);
        $item2['name'] = $d->name;
        $item2['name2'] = $d->account?->name;
        $item2['amount'] = number_format((float) $d->amount, 0);
        $item2['chance'] = $d->chance;
        $item2['formattedDate'] = $d->expected_close ? 'Close '.$d->expected_close->format('d M Y') : 'No close date';
        $item2['showIsAdmin'] = (bool) (auth()->user()->isAdmin());
        if ($item2['showIsAdmin']) {
            $item2['full_name'] = $d->owner?->full_name;
        }
        $item2['move'] = self::data('crm.deals._move', (['deal' => $d]) + get_defined_vars());
        $item1['dealsRows'][] = $item2;
    }
    $props['columnsRows'][] = $item1;
}
