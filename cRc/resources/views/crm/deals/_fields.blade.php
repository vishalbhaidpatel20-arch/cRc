{{--
  Deal fields. Expects $record, $accounts, $contacts (labelled "Name (Account)"), $formOwners; optional $scope.
  A new deal starts in an open stage; an edit offers the current stage and the ones after it (forward only).
--}}
@php
    $stages = $record->exists ? [$record->stage, ...$record->nextStages()] : \App\Models\CrmDeal::OPEN_STAGES;
    $stageOptions = collect($stages)->mapWithKeys(fn ($s) => [$s => \App\Models\CrmDeal::stageLabel($s)])->all();
@endphp
@include('crm._form', ['fields' => [
    ['name' => 'name', 'label' => 'Deal name', 'required' => true, 'max' => 150],
    ['name' => 'crm_account_id', 'label' => 'Account', 'type' => 'select', 'required' => true, 'empty' => 'Choose an account', 'options' => $accounts->pluck('name', 'crm_account_id')->all()],
    ['name' => 'crm_contact_id', 'label' => 'Contact (of that account)', 'type' => 'select', 'empty' => 'No contact', 'options' => $contacts->pluck('name', 'crm_contact_id')->all()],
    ['name' => 'stage', 'label' => 'Stage', 'type' => 'select', 'required' => true, 'options' => $stageOptions],
    ['name' => 'amount', 'label' => 'Amount', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
    ['name' => 'chance', 'label' => 'Chance % (empty = the stage\'s usual)', 'type' => 'number', 'min' => 0, 'max_value' => 100],
    ['name' => 'expected_close', 'label' => 'Expected close', 'type' => 'date'],
    ['name' => 'lost_reason', 'label' => 'Lost reason (needed when the stage is Lost)', 'max' => 255],
]])
