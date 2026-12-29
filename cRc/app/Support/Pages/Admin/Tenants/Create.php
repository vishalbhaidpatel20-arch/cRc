<?php

$props['title'] = 'New tenant';
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['adminTenantsStoreUrl'] = route('admin.tenants.store');
$props['csrf_token'] = csrf_token();
$props['fields'] = self::data('admin.tenants._fields', get_defined_vars());
$props['adminTenantsIndexUrl'] = route('admin.tenants.index');
