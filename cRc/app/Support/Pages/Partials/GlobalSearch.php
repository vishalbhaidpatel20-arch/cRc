<?php

use App\Http\Controllers\SearchController;

$gsModule = request()->routeIs('crm.*') || (request()->routeIs('search') && request()->query('module') === 'crm') ? 'crm' : 'support';
$gsName = SearchController::MODULES[$gsModule];
$props['searchUrl'] = route('search');
$props['gsModule'] = $gsModule;
$props['gsName'] = $gsName;
$props['gsModule2'] = $gsModule === 'crm' ? 'CRM' : 'Support';
$props['search'] = request()->routeIs('search') ? request()->query('q') : '';
$props['gsName2'] = $gsName;
$props['gsName3'] = $gsName;
$props['gsName4'] = $gsName;
