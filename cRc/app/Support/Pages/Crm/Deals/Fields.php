<?php

use App\Models\CrmDeal;

$stages = $record->exists ? [$record->stage, ...$record->nextStages()] : CrmDeal::OPEN_STAGES;
$stageOptions = collect($stages)->mapWithKeys(fn ($s) => [$s => CrmDeal::stageLabel($s)])->all();
$props['form'] = self::data('crm._form', (['fields' => [
    ['name' => 'name', 'label' => 'Deal name', 'required' => true, 'max' => 150],
    ['name' => 'crm_account_id', 'label' => 'Account', 'type' => 'select', 'required' => true, 'empty' => 'Choose an account', 'options' => $accounts->pluck('name', 'crm_account_id')->all()],
    ['name' => 'crm_contact_id', 'label' => 'Contact (of that account)', 'type' => 'select', 'empty' => 'No contact', 'options' => $contacts->pluck('name', 'crm_contact_id')->all()],
    ['name' => 'stage', 'label' => 'Stage', 'type' => 'select', 'required' => true, 'options' => $stageOptions],
    ['name' => 'amount', 'label' => 'Amount', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
    ['name' => 'chance', 'label' => 'Chance % (empty = the stage\'s usual)', 'type' => 'number', 'min' => 0, 'max_value' => 100],
    ['name' => 'expected_close', 'label' => 'Expected close', 'type' => 'date'],
    ['name' => 'lost_reason', 'label' => 'Lost reason (needed when the stage is Lost)', 'max' => 255],
]]) + get_defined_vars());
