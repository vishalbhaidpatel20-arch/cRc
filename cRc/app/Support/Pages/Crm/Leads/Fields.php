<?php

use App\Models\CrmLead;

$active = ! isset($scope) || old('_modal') === $scope;
$val = fn ($key) => $active ? old($key, $lead->{$key}) : $lead->{$key};
$err = fn ($key) => $active ? $errors->first($key) : '';
$props['name'] = $val('name');
$props['showName'] = (bool) ($err('name'));
if ($props['showName']) {
    $props['name2'] = $err('name');
}
$props['company_name'] = $val('company_name');
$props['showCompanyName'] = (bool) ($err('company_name'));
if ($props['showCompanyName']) {
    $props['company_name2'] = $err('company_name');
}
$props['email'] = $val('email');
$props['showEmail'] = (bool) ($err('email'));
if ($props['showEmail']) {
    $props['email2'] = $err('email');
}
$props['phone'] = $val('phone');
$props['showPhone'] = (bool) ($err('phone'));
if ($props['showPhone']) {
    $props['phone2'] = $err('phone');
}
$props['sourcesRows'] = [];
foreach ($sources as $s) {
    $item1 = [];
    $item1['crm_source_id'] = $s->crm_source_id;
    $item1['selected'] = (bool) ((string) $val('crm_source_id') === (string) $s->crm_source_id);
    $item1['name'] = $s->name;
    $props['sourcesRows'][] = $item1;
}
$props['showCrmSourceId'] = (bool) ($err('crm_source_id'));
if ($props['showCrmSourceId']) {
    $props['crm_source_id'] = $err('crm_source_id');
}
$props['showCampaigns'] = (bool) (isset($campaigns));
if ($props['showCampaigns']) {
    $props['campaignsRows'] = [];
    foreach ($campaigns as $c) {
        $item1 = [];
        $item1['crm_campaign_id'] = $c->crm_campaign_id;
        $item1['selected2'] = (bool) ((string) $val('crm_campaign_id') === (string) $c->crm_campaign_id);
        $item1['name2'] = $c->name;
        $props['campaignsRows'][] = $item1;
    }
    $props['showCrmCampaignId'] = (bool) ($err('crm_campaign_id'));
    if ($props['showCrmCampaignId']) {
        $props['crm_campaign_id'] = $err('crm_campaign_id');
    }
}
$props['score'] = $val('score');
$props['showScore'] = (bool) ($err('score'));
if ($props['showScore']) {
    $props['score2'] = $err('score');
}
$props['showExists'] = (bool) ($lead->exists);
if ($props['showExists']) {
    $props['nextStatusesRows'] = [];
    foreach ([$lead->status, ...$lead->nextStatuses()] as $st) {
        $item1 = [];
        $item1['st'] = $st;
        $item1['selected3'] = (bool) ($val('status') === $st);
        $item1['st2'] = CrmLead::statusLabel($st);
        $props['nextStatusesRows'][] = $item1;
    }
    $props['showStatus'] = (bool) ($err('status'));
    if ($props['showStatus']) {
        $props['status'] = $err('status');
    }
}
$props['showIsNotEmpty'] = (bool) ($formOwners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['formOwnersRows'] = [];
    foreach ($formOwners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected4'] = (bool) ((int) $val('owner_id') === $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['formOwnersRows'][] = $item1;
    }
    $props['showOwnerId'] = (bool) ($err('owner_id'));
    if ($props['showOwnerId']) {
        $props['owner_id'] = $err('owner_id');
    }
}
