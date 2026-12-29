<?php

use App\Models\ProfileChangeRequest;

$props['title'] = 'Profile requests';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['requestsRows'] = [];
foreach ($requests as $r) {
    $item1 = [];
    $item1['request_id'] = $r->request_id;
    $item1['adminUsersShowUrl'] = route('admin.users.show', $r->user);
    $item1['full_name'] = $r->user->full_name;
    $item1['diffForHumans'] = $r->created_at?->diffForHumans();
    $item1['proposedRows'] = [];
    foreach ($r->proposed() as $field => $value) {
        $item2 = [];
        $item2['field'] = ProfileChangeRequest::FIELDS[$field];
        $item2['showField'] = (bool) ($field === 'photo_path');
        if ($item2['showField']) {
            $item2['userAvatar'] = self::data('partials.user-avatar', (['class' => 'avatar', 'user' => $r->user]) + get_defined_vars());
            $item2['showValue'] = (bool) ($value);
            if ($item2['showValue']) {
                $item2['adminProfileRequestsPhotoUrl'] = route('admin.profile-requests.photo', $r);
            } else {
            }
        } else {
            $item2['field2'] = $r->user->{$field} ?: '(empty)';
            $item2['value'] = $value ?: '(empty)';
        }
        $item1['proposedRows'][] = $item2;
    }
    $item1['adminProfileRequestsApproveUrl'] = route('admin.profile-requests.approve', $r);
    $item1['csrf_token'] = csrf_token();
    $item1['adminProfileRequestsRejectUrl'] = route('admin.profile-requests.reject', $r);
    $item1['csrf_token2'] = csrf_token();
    $props['requestsRows'][] = $item1;
}
