{{-- Contact fields. Expects $record, $accounts (visible active accounts plus the current one), $formOwners; optional $scope. --}}
@include('crm._form', ['fields' => [
    ['name' => 'crm_account_id', 'label' => 'Account', 'type' => 'select', 'required' => true, 'empty' => 'Choose an account', 'options' => $accounts->pluck('name', 'crm_account_id')->all()],
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'max' => 120],
    ['name' => 'designation', 'label' => 'Designation', 'max' => 100],
    ['name' => 'department', 'label' => 'Department', 'max' => 100],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'max' => 190],
    ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'max' => 30],
    ['name' => 'whatsapp', 'label' => 'WhatsApp', 'type' => 'tel', 'max' => 30],
]])
