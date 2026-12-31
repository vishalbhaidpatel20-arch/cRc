<?php

use App\Models\CrmDeal;
use App\Support\UserTime;
use Illuminate\Support\HtmlString;

$props['title'] = $record->name;
$props['listUrl'] = route('crm.deals.index');
$props['previousDealUrl'] = $adjacentDeals[0] ? route('crm.deals.show', $adjacentDeals[0]->crm_deal_id) : null;
$props['nextDealUrl'] = $adjacentDeals[1] ? route('crm.deals.show', $adjacentDeals[1]->crm_deal_id) : null;
$props['name'] = $record->name;
$props['amount'] = number_format((float) $record->amount, 2);
$props['chance'] = $record->chance.'%';
$props['expectedClose'] = $record->expected_close?->format('d M Y') ?? '—';
$props['owner'] = $record->owner?->full_name ?? '—';
$props['stage'] = $record->stage;
$props['stage2'] = CrmDeal::stageLabel($record->stage);
$props['showIsActive'] = (bool) (! ($record->is_active));
$props['move'] = self::data('crm.deals._move', (['deal' => $record]) + get_defined_vars());
$props['canRecord'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord']) {
    $props['crmDealsEditUrl'] = route('crm.deals.edit', $record);
}
$props['toggle'] = self::data('crm._toggle', (['route' => 'crm.deals.active']) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['showLostReason'] = (bool) ($errors->has('stage') || $errors->has('lost_reason'));
if ($props['showLostReason']) {
    $props['stage3'] = $errors->first('stage') ?: $errors->first('lost_reason');
}
$props['showIsClosed'] = (bool) ($record->isClosed());
if ($props['showIsClosed']) {
    $props['stage4'] = strtolower(CrmDeal::stageLabel($record->stage));
}
$props['details'] = self::data('crm._details', (['rows' => [
    'Account' => $record->account ? new HtmlString('<a href="'.e(route('crm.accounts.show', $record->account)).'">'.e($record->account->name).'</a>') : null,
    'Contact' => $record->contact ? new HtmlString('<a href="'.e(route('crm.contacts.show', $record->contact)).'">'.e($record->contact->name).'</a>') : null,
    'Amount' => number_format((float) $record->amount, 2),
    'Chance' => $record->chance.'%',
    'Weighted amount' => number_format($record->weightedAmount(), 2),
    'Expected close' => $record->expected_close?->format('d M Y'),
    'Closed' => $record->closed_at ? UserTime::local($record->closed_at, UserTime::zone(request()))->format('d M Y') : null,
    'Lost reason' => $record->lost_reason,
    'From lead' => $record->lead ? new HtmlString('<a href="'.e(route('crm.leads.show', $record->lead)).'">'.e($record->lead->name).'</a>') : null,
    'Owner' => $record->owner?->full_name,
]]) + get_defined_vars());
$props['historyRows'] = [];
foreach ($history as $h) {
    $item1 = [];
    $item1['formattedDate'] = UserTime::local($h->changed_at, UserTime::zone(request()))->format('d M Y, H:i');
    $item1['from_stage'] = $h->from_stage ? CrmDeal::stageLabel($h->from_stage) : 'Created';
    $item1['to_stage'] = $h->to_stage;
    $item1['to_stage2'] = CrmDeal::stageLabel($h->to_stage);
    $item1['full_name'] = $h->user?->full_name;
    $props['historyRows'][] = $item1;
}
$props['activities'] = self::data('crm._activities', get_defined_vars());
$props['canRecord2'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'deal-edit', 'marker' => 'deal-edit', 'title' => 'Edit deal', 'action' => route('crm.deals.update', $record), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['fields'] = self::data('crm.deals._fields', (['scope' => 'deal-edit']) + get_defined_vars());
}
