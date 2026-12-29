<?php

$props['title'] = 'New agent';
$props['adminUsersStoreUrl'] = route('admin.users.store');
$props['csrf_token'] = csrf_token();
$props['fields'] = self::data('admin.users._fields', get_defined_vars());
$props['adminUsersIndexUrl'] = route('admin.users.index');
