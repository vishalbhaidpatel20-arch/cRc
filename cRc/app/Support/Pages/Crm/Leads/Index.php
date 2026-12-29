<?php

use App\Models\CrmLead;
use Illuminate\Support\Arr;

$props['title'] = 'Leads';
$isAdmin = auth()->user()->isAdmin();
$highlight = session('highlight');
$props['cards'] = self::data('crm.leads._cards', (['current' => $leadStatus]) + get_defined_vars());
$props['crmReportsOwnersUrl'] = route('crm.reports.owners');
$props['crmLeadsCreateUrl'] = route('crm.leads.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = request('q');
$props['showLeadStatus'] = (bool) ($leadStatus !== '');
if ($props['showLeadStatus']) {
    $props['leadStatus'] = $leadStatus;
}
$props['filterSourcesRows'] = [];
foreach ($filterSources as $s) {
    $item1 = [];
    $item1['crm_source_id'] = $s->crm_source_id;
    $item1['selected'] = (bool) (request('source_id') == $s->crm_source_id);
    $item1['name'] = $s->name;
    $props['filterSourcesRows'][] = $item1;
}
$props['showIsAdmin'] = (bool) ($isAdmin);
if ($props['showIsAdmin']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected2'] = (bool) (request('owner_id') == $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
}
$props['selected'] = (bool) ($active === 'active');
$props['selected2'] = (bool) ($active === 'inactive');
$props['selected3'] = (bool) ($active === 'all');
$props['showIsAdmin2'] = (bool) ($isAdmin);
$props['leadsRows'] = [];
foreach ($leads as $l) {
    $item1 = [];
    $item1['classes'] = Arr::toCssClasses(['row-new' => $highlight === $l->crm_lead_id]);
    $item1['crm_lead_id'] = $l->crm_lead_id;
    $item1['crmLeadsShowUrl'] = route('crm.leads.show', $l);
    $item1['name2'] = $l->name;
    $item1['showHighlight'] = (bool) ($highlight === $l->crm_lead_id);
    $item1['showIsActive'] = (bool) (! ($l->is_active));
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'lead', 'id' => $l->crm_lead_id]) + get_defined_vars());
    $item1['company_name'] = $l->company_name;
    $item1['email'] = $l->email;
    $item1['phone'] = $l->phone;
    $item1['name3'] = $l->source?->name;
    $item1['status'] = $l->status;
    $item1['status2'] = CrmLead::statusLabel($l->status);
    $item1['score'] = $l->score;
    $item1['showIsAdmin'] = (bool) ($isAdmin);
    if ($item1['showIsAdmin']) {
        $item1['full_name2'] = $l->owner?->full_name;
    }
    $item1['formattedDate'] = $l->created_at?->format('d M Y');
    $item1['canL'] = (bool) (auth()->user()->can('update', $l));
    if ($item1['canL']) {
        $item1['crmLeadsEditUrl'] = route('crm.leads.edit', $l);
        $item1['crm_lead_id2'] = $l->crm_lead_id;
    }
    $item1['crmLeadsActiveUrl'] = route('crm.leads.active', $l);
    $item1['csrf_token'] = csrf_token();
    $item1['is_active'] = $l->is_active ? 'Deactivate' : 'Activate';
    $props['leadsRows'][] = $item1;
}
if (! $props['leadsRows']) {
    $props['isAdmin'] = $isAdmin ? 10 : 9;
}
$props['leadsRows2'] = [];
foreach ($leads as $l) {
    $item1 = [];
    $item1['canL2'] = (bool) (auth()->user()->can('update', $l));
    if ($item1['canL2']) {
        $item1['modal'] = self::data('components.modal', (['id' => 'lead-edit-'.$l->crm_lead_id, 'marker' => 'lead-edit-'.$l->crm_lead_id, 'title' => 'Edit lead', 'action' => route('crm.leads.update', $l), 'method' => 'PUT', 'submit' => 'Save changes']));
        $item1['fields'] = self::data('crm.leads._fields', (['lead' => $l, 'sources' => $sources, 'formOwners' => $formOwners, 'scope' => 'lead-edit-'.$l->crm_lead_id]) + get_defined_vars());
    }
    $props['leadsRows2'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $leads]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'lead-modal', 'marker' => 'lead-new', 'title' => 'New lead', 'action' => route('crm.leads.store'), 'submit' => 'Create lead', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('crm.leads._fields', (['lead' => $newLead, 'scope' => 'lead-new']) + get_defined_vars());
