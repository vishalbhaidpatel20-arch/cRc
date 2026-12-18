{{-- Account fields (pop-ups and the stand-alone page). Expects $record, $formOwners; optional $scope. --}}
@include('crm._form', ['fields' => [
    ['name' => 'name', 'label' => 'Name', 'required' => true, 'max' => 150],
    ['name' => 'industry', 'label' => 'Industry', 'max' => 100],
    ['name' => 'website', 'label' => 'Website', 'type' => 'url', 'max' => 190],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'max' => 190],
    ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'max' => 30],
    ['name' => 'city', 'label' => 'City', 'max' => 80],
    ['name' => 'country', 'label' => 'Country', 'max' => 80],
]])
