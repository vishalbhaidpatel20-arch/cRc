<?php

use App\Support\UserTime;
use Illuminate\Support\Arr;

$props['title'] = 'Users';
$highlight = session('highlight');
$props['adminProfileRequestsIndexUrl'] = route('admin.profile-requests.index');
$props['showPendingRequests'] = (bool) ($pendingRequests);
if ($props['showPendingRequests']) {
    $props['pendingRequests'] = $pendingRequests;
}
$props['adminUsersCreateUrl'] = route('admin.users.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = request('q');
$props['usersRows'] = [];
foreach ($users as $u) {
    $item1 = [];
    $item1['showIsAgent'] = (bool) ($u->isAgent());
    if ($item1['showIsAgent']) {
        $item1['user_id'] = $u->user_id;
        $item1['adminUsersDestroyUrl'] = route('admin.users.destroy', $u);
        $item1['full_name'] = $u->full_name;
        $item1['csrf_token'] = csrf_token();
    }
    $props['usersRows'][] = $item1;
}
$props['usersRows2'] = [];
foreach ($users as $u) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $u->user_id]);
    $item1['user_id2'] = $u->user_id;
    $item1['showIsAgent2'] = (bool) ($u->isAgent());
    if ($item1['showIsAgent2']) {
        $item1['adminUsersShowUrl'] = route('admin.users.show', $u);
        $item1['full_name2'] = $u->full_name;
    } else {
        $item1['full_name3'] = $u->full_name;
    }
    $item1['showHighlight'] = (bool) ($highlight === $u->user_id);
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'user', 'id' => $u->user_id]) + get_defined_vars());
    $item1['email'] = $u->email;
    $item1['isAdmin'] = $u->isAdmin() ? 'customization' : 'query';
    $item1['role'] = ucfirst($u->role);
    $item1['companyName'] = $u->companyName();
    $item1['all_companies'] = $u->all_companies ? 'All' : 'Selected';
    $item1['is_active'] = $u->is_active ? 'green' : 'late';
    $item1['is_active2'] = $u->is_active ? 'Active' : 'Inactive';
    $item1['showIsAgent3'] = (bool) ($u->isAgent());
    if ($item1['showIsAgent3']) {
        $item1['user_id3'] = $u->user_id;
    }
    $props['usersRows2'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $users]) + get_defined_vars());
$tz = UserTime::zone(request());
$props['deletedRows'] = [];
foreach ($deleted as $d) {
    $item1 = [];
    $item1['user_id4'] = $d->user_id;
    $item1['adminUsersRestoreUrl'] = route('admin.users.restore', $d);
    $item1['full_name4'] = $d->full_name;
    $item1['csrf_token2'] = csrf_token();
    $props['deletedRows'][] = $item1;
}
$props['deletedRows2'] = [];
foreach ($deleted as $d) {
    $item1 = [];
    $item1['user_id5'] = $d->user_id;
    $item1['full_name5'] = $d->full_name;
    $item1['pinButton2'] = self::data('partials.pin-button', (['type' => 'deleted', 'id' => $d->user_id]) + get_defined_vars());
    $item1['email2'] = $d->email;
    $item1['formattedDate'] = UserTime::local($d->deleted_at, $tz)->format('d M Y, H:i');
    $item1['user_id6'] = $d->user_id;
    $props['deletedRows2'][] = $item1;
}
$props['modal'] = self::data('components.modal', (['id' => 'user-modal', 'marker' => 'user', 'title' => 'New agent', 'action' => route('admin.users.store'), 'submit' => 'Create agent', 'note' => 'You set a temporary password and pass it on yourself. Agents cannot register on their own.', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('admin.users._fields', get_defined_vars());
