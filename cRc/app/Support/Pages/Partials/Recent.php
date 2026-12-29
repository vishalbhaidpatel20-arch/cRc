<?php

$props['user_id'] = auth()->user()->user_id;
$props['homeRoute'] = route(auth()->user()->homeRoute());
$props['crmDashboardUrl'] = route('crm.dashboard');
