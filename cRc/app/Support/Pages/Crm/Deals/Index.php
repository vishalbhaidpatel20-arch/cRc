<?php

use App\Models\CrmDeal;

$props['title'] = 'Deals';
$props['crmDealsBoardUrl'] = route('crm.deals.board');
$props['crmDealsCreateUrl'] = route('crm.deals.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['pipeline'] = self::data('crm.deals._pipeline', get_defined_vars());
$props['q'] = $filters['q'] ?? '';
$props['selected'] = (bool) ($filters['stage'] === 'open');
$props['stages'] = [];
foreach (CrmDeal::STAGES as $s) {
    $item1 = [];
    $item1['s'] = $s;
    $item1['selected'] = (bool) ($filters['stage'] === $s);
    $item1['s2'] = CrmDeal::stageLabel($s);
    $props['stages'][] = $item1;
}
$props['filterAccountsRows'] = [];
foreach ($filterAccounts as $a) {
    $item1 = [];
    $item1['crm_account_id'] = $a->crm_account_id;
    $item1['selected2'] = (bool) ((string) $filters['account_id'] === (string) $a->crm_account_id);
    $item1['name'] = $a->name;
    $props['filterAccountsRows'][] = $item1;
}
$props['selected2'] = (bool) ($filters['closing'] === 'month');
$props['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected3'] = (bool) ((string) ($filters['owner_id'] ?? '') === (string) $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
}
$props['selected3'] = (bool) (($filters['active'] ?? 'active') === 'active');
$props['selected4'] = (bool) (($filters['active'] ?? '') === 'inactive');
$props['selected5'] = (bool) (($filters['active'] ?? '') === 'all');
$props['showIsNotEmpty2'] = (bool) ($owners->isNotEmpty());
$props['recordsRows'] = [];
foreach ($records as $d) {
    $item1 = [];
    $item1['crm_deal_id'] = $d->crm_deal_id;
    $item1['crmDealsShowUrl'] = route('crm.deals.show', $d);
    $item1['name2'] = $d->name;
    $item1['showIsActive'] = (bool) (! ($d->is_active));
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'deal', 'id' => $d->crm_deal_id]) + get_defined_vars());
    $item1['showAccount'] = (bool) ($d->account);
    if ($item1['showAccount']) {
        $item1['crmAccountsShowUrl'] = route('crm.accounts.show', $d->account);
        $item1['name3'] = $d->account->name;
    }
    $item1['stage'] = $d->stage;
    $item1['stage2'] = CrmDeal::stageLabel($d->stage);
    $item1['amount'] = number_format((float) $d->amount, 2);
    $item1['chance'] = $d->chance;
    $item1['weightedAmount'] = number_format($d->weightedAmount(), 2);
    $item1['formattedDate'] = $d->expected_close?->format('d M Y');
    $item1['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
    if ($item1['showIsNotEmpty']) {
        $item1['full_name2'] = $d->owner?->full_name;
    }
    $item1['canD'] = (bool) (auth()->user()->can('update', $d));
    if ($item1['canD']) {
        $item1['crmDealsEditUrl'] = route('crm.deals.edit', $d);
    }
    $item1['toggle'] = self::data('crm._toggle', (['record' => $d, 'route' => 'crm.deals.active']) + get_defined_vars());
    $props['recordsRows'][] = $item1;
}
if (! $props['recordsRows']) {
    $props['isNotEmpty'] = $owners->isNotEmpty() ? 9 : 8;
}
$props['editModal'] = null;
$marker = old('_modal');
if ($errors->any() && is_string($marker) && preg_match('/^deal-edit-(\d+)$/', $marker, $matches)) {
    $editRecord = $records->getCollection()->firstWhere('crm_deal_id', (int) $matches[1]);
    if ($editRecord && auth()->user()->can('update', $editRecord)) {
        $props['editModal'] = [
            'formType' => 'deals',
            'modal' => self::data('components.modal', [
                'id' => 'crm-record-edit-modal',
                'marker' => $marker,
                'title' => 'Edit deal',
                'action' => route('crm.deals.update', $editRecord),
                'method' => 'PUT',
                'submit' => 'Save changes',
            ] + get_defined_vars()),
            'fields' => self::data('crm.deals._fields', (['record' => $editRecord, 'scope' => $marker]) + get_defined_vars()),
        ];
    }
}
$props['pager'] = self::data('partials.pager', (['paginator' => $records]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'deal-modal', 'marker' => 'deal-new', 'title' => 'New deal', 'action' => route('crm.deals.store'), 'submit' => 'Create deal', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('crm.deals._fields', (['record' => $blank, 'scope' => 'deal-new']) + get_defined_vars());
