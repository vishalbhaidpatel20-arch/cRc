<?php

use App\Support\UserTime;

$props['title'] = 'CRM contacts';
$props['crmContactsCreateUrl'] = route('crm.contacts.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = $filters['q'] ?? '';
$props['filterAccountsRows'] = [];
foreach ($filterAccounts as $a) {
    $item1 = [];
    $item1['crm_account_id'] = $a->crm_account_id;
    $item1['selected'] = (bool) ((string) $filters['account_id'] === (string) $a->crm_account_id);
    $item1['name'] = $a->name;
    $props['filterAccountsRows'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected2'] = (bool) ((string) ($filters['owner_id'] ?? '') === (string) $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
}
$props['selected'] = (bool) (($filters['active'] ?? 'active') === 'active');
$props['selected2'] = (bool) (($filters['active'] ?? '') === 'inactive');
$props['selected3'] = (bool) (($filters['active'] ?? '') === 'all');
$props['showIsNotEmpty2'] = (bool) ($owners->isNotEmpty());
$props['recordsRows'] = [];
foreach ($records as $c) {
    $item1 = [];
    $item1['crm_contact_id'] = $c->crm_contact_id;
    $item1['crmContactsShowUrl'] = route('crm.contacts.show', $c);
    $item1['name2'] = $c->name;
    $item1['showIsActive'] = (bool) (! ($c->is_active));
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'crm_contact', 'id' => $c->crm_contact_id]) + get_defined_vars());
    $item1['showAccount'] = (bool) ($c->account);
    if ($item1['showAccount']) {
        $item1['crmAccountsShowUrl'] = route('crm.accounts.show', $c->account);
        $item1['name3'] = $c->account->name;
    }
    $item1['designation'] = $c->designation;
    $item1['showEmail'] = (bool) ($c->email);
    if ($item1['showEmail']) {
        $item1['email'] = $c->email;
        $item1['email2'] = $c->email;
    }
    $item1['showPhone'] = (bool) ($c->phone);
    if ($item1['showPhone']) {
        $item1['phone'] = $c->phone;
        $item1['phone2'] = $c->phone;
    }
    $item1['formattedDate'] = $c->last_contacted_at ? UserTime::local($c->last_contacted_at, UserTime::zone(request()))->format('d M Y') : 'Never';
    $item1['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
    if ($item1['showIsNotEmpty']) {
        $item1['full_name2'] = $c->owner?->full_name;
    }
    $item1['canC'] = (bool) (auth()->user()->can('update', $c));
    if ($item1['canC']) {
        $item1['crmContactsEditUrl'] = route('crm.contacts.edit', $c);
    }
    $item1['toggle'] = self::data('crm._toggle', (['record' => $c, 'route' => 'crm.contacts.active']) + get_defined_vars());
    $props['recordsRows'][] = $item1;
}
if (! $props['recordsRows']) {
    $props['isNotEmpty'] = $owners->isNotEmpty() ? 8 : 7;
}
$props['editModal'] = null;
$marker = old('_modal');
if ($errors->any() && is_string($marker) && preg_match('/^contact-edit-(\d+)$/', $marker, $matches)) {
    $editRecord = $records->getCollection()->firstWhere('crm_contact_id', (int) $matches[1]);
    if ($editRecord && auth()->user()->can('update', $editRecord)) {
        $props['editModal'] = [
            'formType' => 'contacts',
            'modal' => self::data('components.modal', [
                'id' => 'crm-record-edit-modal',
                'marker' => $marker,
                'title' => 'Edit contact',
                'action' => route('crm.contacts.update', $editRecord),
                'method' => 'PUT',
                'submit' => 'Save changes',
            ] + get_defined_vars()),
            'fields' => self::data('crm.contacts._fields', (['record' => $editRecord, 'scope' => $marker]) + get_defined_vars()),
        ];
    }
}
$props['pager'] = self::data('partials.pager', (['paginator' => $records]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'contact-modal', 'marker' => 'contact-new', 'title' => 'New contact', 'action' => route('crm.contacts.store'), 'submit' => 'Create contact', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('crm.contacts._fields', (['record' => $blank, 'scope' => 'contact-new']) + get_defined_vars());
