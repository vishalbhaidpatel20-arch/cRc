<?php

use App\Models\CrmActivity;

$props['modal'] = self::data('components.modal', (['id' => 'finish-'.$item->crm_activity_id, 'marker' => ($item->kind === 'call' ? 'call' : 'event').'-finish-'.$item->crm_activity_id, 'title' => 'Finish '.$item->kind, 'action' => route('crm.activities.finish', $item), 'submit' => 'Save', 'note' => 'Once done or cancelled it is final.']));
$props['showKind'] = (bool) ($item->kind === 'call');
if ($props['showKind']) {
    $props['outcomes'] = [];
    foreach (CrmActivity::OUTCOMES as $o) {
        $item1 = [];
        $item1['o'] = $o;
        $item1['o2'] = CrmActivity::label($o);
        $props['outcomes'][] = $item1;
    }
}
$props['full'] = url()->full();
