<?php

use App\Models\ProfileChangeRequest;

$props['title'] = 'My profile';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['userAvatar'] = self::data('partials.user-avatar', (['class' => 'avatar xl']) + get_defined_vars());
$props['full_name'] = $user->full_name;
$props['designation'] = $user->designation ?: ($user->isAdmin() ? 'Administrator' : 'Support agent');
$props['companyName'] = $user->companyName();
$props['role'] = ucfirst($user->role);
$props['showPending'] = (bool) ($pending);
if ($props['showPending']) {
    $props['proposedRows'] = [];
    foreach ($pending->proposed() as $field => $value) {
        $item1 = [];
        $item1['field'] = ProfileChangeRequest::FIELDS[$field];
        $item1['field2'] = $field === 'photo_path' ? ($value ? 'new picture' : 'remove it') : ($value ?: '(empty)');
        $props['proposedRows'][] = $item1;
    }
    $props['accountRequestCancelUrl'] = route('account.request.cancel');
    $props['csrf_token'] = csrf_token();
}
$props['accountUpdateUrl'] = route('account.update');
$props['csrf_token2'] = csrf_token();
$props['fields'] = self::data('account._fields', get_defined_vars());
$props['isAgent'] = $user->isAgent() ? 'Send for approval' : 'Save changes';
$props['showIsAgent'] = (bool) ($user->isAgent());
if ($props['showIsAgent']) {
    $props['accountDestroyUrl'] = route('account.destroy');
    $props['csrf_token3'] = csrf_token();
    $props['showModal'] = (bool) (! old('_modal'));
    if ($props['showModal']) {
        $props['errorPassword'] = (bool) ($errors->has('password'));
        if ($props['errorPassword']) {
            $message = $errors->first('password');
            $props['message'] = $message;
        }
    }
}
