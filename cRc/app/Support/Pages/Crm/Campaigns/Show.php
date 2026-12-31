<?php

use App\Models\CrmCampaign;
use App\Models\CrmCampaignMember;
use App\Support\UserTime;

$props['title'] = $record->name;
$props['listUrl'] = route('crm.campaigns.index');
$props['name'] = $record->name;
$props['status'] = $record->status;
$props['status2'] = CrmCampaign::label($record->status);
$props['showIsActive'] = (bool) (! ($record->is_active));
$props['canRecord'] = (bool) (auth()->user()->can('manageMembers', $record));
if ($props['canRecord']) {
    $props['crmCampaignsShowUrl'] = route('crm.campaigns.show', $record);
}
$props['canRecord2'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord2']) {
    $props['crmCampaignsEditUrl'] = route('crm.campaigns.edit', $record);
}
$props['toggle'] = self::data('crm._toggle', (['route' => 'crm.campaigns.active']) + get_defined_vars());
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['members'] = $results['members'];
$props['contacted'] = $results['contacted'];
$props['responded'] = $results['responded'];
$props['members2'] = $results['members'] ? round($results['responded'] * 100 / $results['members']).'%' : '—';
$props['leads'] = $results['leads'];
$props['converted'] = $results['converted'];
$props['deals_won'] = $results['deals_won'];
$props['won_amount'] = number_format($results['won_amount'], 0);
$props['details'] = self::data('crm._details', (['rows' => [
    'Channel' => CrmCampaign::label($record->channel),
    'Runs' => trim(($record->starts_on?->format('d M Y') ?? '').' – '.($record->ends_on?->format('d M Y') ?? ''), ' –'),
    'Budget' => number_format((float) $record->budget, 2),
    'Owner' => $record->owner?->full_name,
]]) + get_defined_vars());
$props['membersRows'] = [];
foreach ($members as $m) {
    $item1 = [];
    $item1['showLead'] = (bool) ($m->lead);
    if ($item1['showLead']) {
        $item1['crmLeadsShowUrl'] = route('crm.leads.show', $m->lead);
        $item1['name'] = $m->lead->name;
    } else {
        $item1['showContact'] = (bool) ($m->contact);
        if ($item1['showContact']) {
            $item1['crmContactsShowUrl'] = route('crm.contacts.show', $m->contact);
            $item1['name2'] = $m->contact->name;
        }
    }
    $item1['lead'] = $m->lead ? 'Lead' : 'Contact';
    $item1['email'] = $m->lead?->email ?? $m->contact?->email;
    $item1['status'] = $m->status;
    $item1['status2'] = CrmCampaign::label($m->status);
    $item1['formattedDate'] = $m->responded_at ? UserTime::local($m->responded_at, UserTime::zone(request()))->format('d M Y') : '';
    $item1['canRecord'] = (bool) (auth()->user()->can('manageMembers', $record));
    if ($item1['canRecord']) {
        $item1['crmCampaignsMembersStatusUrl'] = route('crm.campaigns.members.status', [$record, $m->crm_campaign_member_id]);
        $item1['csrf_token'] = csrf_token();
        $item1['statuses'] = [];
        foreach (CrmCampaignMember::STATUSES as $s) {
            $item2 = [];
            $item2['s'] = $s;
            $item2['selected'] = (bool) ($m->status === $s);
            $item2['s2'] = CrmCampaign::label($s);
            $item1['statuses'][] = $item2;
        }
    }
    $props['membersRows'][] = $item1;
}
$props['canRecord3'] = (bool) (auth()->user()->can('manageMembers', $record));
if ($props['canRecord3']) {
    $props['modal'] = self::data('components.modal', (['id' => 'members-modal', 'marker' => 'campaign-members', 'title' => 'Add members', 'action' => route('crm.campaigns.members.store', $record), 'submit' => 'Add', 'note' => 'Hold Ctrl (or Cmd) to pick several. Only your own leads and contacts are listed.']));
    $mo = old('_modal') === 'campaign-members';
    $props['pickLeadsRows'] = [];
    foreach ($pickLeads as $l) {
        $item1 = [];
        $item1['crm_lead_id'] = $l->crm_lead_id;
        $item1['selected'] = (bool) ($mo && in_array($l->crm_lead_id, (array) old('lead_ids', [])));
        $item1['name3'] = $l->name;
        $props['pickLeadsRows'][] = $item1;
    }
    $props['showLeadIds'] = (bool) ($mo && $errors->has('lead_ids'));
    if ($props['showLeadIds']) {
        $props['lead_ids'] = $errors->first('lead_ids');
    }
    $props['pickContactsRows'] = [];
    foreach ($pickContacts as $c) {
        $item1 = [];
        $item1['crm_contact_id'] = $c->crm_contact_id;
        $item1['selected2'] = (bool) ($mo && in_array($c->crm_contact_id, (array) old('contact_ids', [])));
        $item1['name4'] = $c->name;
        $props['pickContactsRows'][] = $item1;
    }
    $props['showContactIds'] = (bool) ($mo && $errors->has('contact_ids'));
    if ($props['showContactIds']) {
        $props['contact_ids'] = $errors->first('contact_ids');
    }
}
$props['canRecord4'] = (bool) (auth()->user()->can('update', $record));
if ($props['canRecord4']) {
    $props['modal2'] = self::data('components.modal', (['id' => 'campaign-edit', 'marker' => 'campaign-edit', 'title' => 'Edit campaign', 'action' => route('crm.campaigns.update', $record), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['fields'] = self::data('crm.campaigns._fields', (['scope' => 'campaign-edit']) + get_defined_vars());
}
