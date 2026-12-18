{{-- Campaign fields. Expects $record, $formOwners; optional $scope. --}}
@include('crm._form', ['fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'max' => 150],
    ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'required' => true, 'options' => collect(\App\Models\CrmCampaign::CHANNELS)->mapWithKeys(fn ($c) => [$c => \App\Models\CrmCampaign::label($c)])->all()],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'options' => collect(\App\Models\CrmCampaign::STATUSES)->mapWithKeys(fn ($s) => [$s => \App\Models\CrmCampaign::label($s)])->all()],
    ['name' => 'starts_on', 'label' => 'Starts on', 'type' => 'date'],
    ['name' => 'ends_on', 'label' => 'Ends on', 'type' => 'date'],
    ['name' => 'budget', 'label' => 'Budget', 'type' => 'number', 'min' => 0, 'step' => '0.01'],
]])
