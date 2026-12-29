<?php

$props['title'] = 'Accounts';
$props['crmAccountsCreateUrl'] = route('crm.accounts.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = $filters['q'] ?? '';
$props['industryRows'] = [];
foreach ($filterValues['industry'] as $v) {
    $item1 = [];
    $item1['v'] = $v;
    $item1['selected'] = (bool) ($filters['industry'] === $v);
    $item1['v2'] = $v;
    $props['industryRows'][] = $item1;
}
$props['cityRows'] = [];
foreach ($filterValues['city'] as $v) {
    $item1 = [];
    $item1['v3'] = $v;
    $item1['selected2'] = (bool) ($filters['city'] === $v);
    $item1['v4'] = $v;
    $props['cityRows'][] = $item1;
}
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
$props['selected'] = (bool) (($filters['active'] ?? 'active') === 'active');
$props['selected2'] = (bool) (($filters['active'] ?? '') === 'inactive');
$props['selected3'] = (bool) (($filters['active'] ?? '') === 'all');
$props['showIsNotEmpty2'] = (bool) ($owners->isNotEmpty());
$props['recordsRows'] = [];
foreach ($records as $a) {
    $item1 = [];
    $item1['crm_account_id'] = $a->crm_account_id;
    $item1['crmAccountsShowUrl'] = route('crm.accounts.show', $a);
    $item1['name'] = $a->name;
    $item1['showIsActive'] = (bool) (! ($a->is_active));
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'account', 'id' => $a->crm_account_id]) + get_defined_vars());
    $item1['industry'] = $a->industry;
    $item1['city'] = $a->city;
    $item1['contacts_count'] = $a->contacts_count;
    $item1['open_deals_count'] = $a->open_deals_count;
    $item1['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
    if ($item1['showIsNotEmpty']) {
        $item1['full_name2'] = $a->owner?->full_name;
    }
    $item1['formattedDate'] = $a->created_at?->format('d M Y');
    $item1['canA'] = (bool) (auth()->user()->can('update', $a));
    if ($item1['canA']) {
        $item1['crmAccountsEditUrl'] = route('crm.accounts.edit', $a);
    }
    $item1['toggle'] = self::data('crm._toggle', (['record' => $a, 'route' => 'crm.accounts.active']) + get_defined_vars());
    $props['recordsRows'][] = $item1;
}
if (! $props['recordsRows']) {
    $props['isNotEmpty'] = $owners->isNotEmpty() ? 8 : 7;
}
$props['editModal'] = null;
$marker = old('_modal');
if ($errors->any() && is_string($marker) && preg_match('/^account-edit-(\d+)$/', $marker, $matches)) {
    $editRecord = $records->getCollection()->firstWhere('crm_account_id', (int) $matches[1]);
    if ($editRecord && auth()->user()->can('update', $editRecord)) {
        $props['editModal'] = [
            'formType' => 'accounts',
            'modal' => self::data('components.modal', [
                'id' => 'crm-record-edit-modal',
                'marker' => $marker,
                'title' => 'Edit account',
                'action' => route('crm.accounts.update', $editRecord),
                'method' => 'PUT',
                'submit' => 'Save changes',
            ] + get_defined_vars()),
            'fields' => self::data('crm.accounts._fields', (['record' => $editRecord, 'scope' => $marker]) + get_defined_vars()),
        ];
    }
}
$props['pager'] = self::data('partials.pager', (['paginator' => $records]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'account-modal', 'marker' => 'company-new', 'title' => 'New account', 'action' => route('crm.accounts.store'), 'submit' => 'Create account', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('crm.accounts._fields', (['record' => $blank, 'scope' => 'company-new']) + get_defined_vars());
