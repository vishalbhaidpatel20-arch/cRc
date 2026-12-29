<?php

use App\Models\CrmCampaign;

$props['title'] = 'Campaigns';
$props['crmCampaignsCreateUrl'] = route('crm.campaigns.create');
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = $filters['q'] ?? '';
$props['statuses'] = [];
foreach (CrmCampaign::STATUSES as $s) {
    $item1 = [];
    $item1['s'] = $s;
    $item1['selected'] = (bool) ($filters['campaign_status'] === $s);
    $item1['s2'] = CrmCampaign::label($s);
    $props['statuses'][] = $item1;
}
$props['channels'] = [];
foreach (CrmCampaign::CHANNELS as $c) {
    $item1 = [];
    $item1['c'] = $c;
    $item1['selected2'] = (bool) ($filters['channel'] === $c);
    $item1['c2'] = CrmCampaign::label($c);
    $props['channels'][] = $item1;
}
$props['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected3'] = (bool) ((string) ($filters['owner_id'] ?? '') === (string) $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
}
$props['selected'] = (bool) (($filters['active'] ?? 'active') === 'active');
$props['selected2'] = (bool) (($filters['active'] ?? '') === 'inactive');
$props['selected3'] = (bool) (($filters['active'] ?? '') === 'all');
$props['showIsNotEmpty2'] = (bool) ($owners->isNotEmpty());
$props['recordsRows'] = [];
foreach ($records as $c) {
    $item1 = [];
    $item1['crm_campaign_id'] = $c->crm_campaign_id;
    $item1['crmCampaignsShowUrl'] = route('crm.campaigns.show', $c);
    $item1['name'] = $c->name;
    $item1['showIsActive'] = (bool) (! ($c->is_active));
    $item1['pinButton'] = self::data('partials.pin-button', (['type' => 'campaign', 'id' => $c->crm_campaign_id]) + get_defined_vars());
    $item1['channel'] = CrmCampaign::label($c->channel);
    $item1['status'] = $c->status;
    $item1['status2'] = CrmCampaign::label($c->status);
    $item1['formattedDate'] = $c->starts_on?->format('d M Y');
    $item1['formattedDate2'] = $c->ends_on?->format('d M Y');
    $item1['budget'] = number_format((float) $c->budget, 2);
    $item1['members_count'] = $c->members_count;
    $item1['responded_count'] = $c->responded_count;
    $item1['leads_count'] = $c->leads_count;
    $item1['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
    if ($item1['showIsNotEmpty']) {
        $item1['full_name2'] = $c->owner?->full_name;
    }
    $item1['canC'] = (bool) (auth()->user()->can('update', $c));
    if ($item1['canC']) {
        $item1['crmCampaignsEditUrl'] = route('crm.campaigns.edit', $c);
    }
    $item1['toggle'] = self::data('crm._toggle', (['record' => $c, 'route' => 'crm.campaigns.active']) + get_defined_vars());
    $props['recordsRows'][] = $item1;
}
if (! $props['recordsRows']) {
    $props['isNotEmpty'] = $owners->isNotEmpty() ? 11 : 10;
}
$props['editModal'] = null;
$marker = old('_modal');
if ($errors->any() && is_string($marker) && preg_match('/^campaign-edit-(\d+)$/', $marker, $matches)) {
    $editRecord = $records->getCollection()->firstWhere('crm_campaign_id', (int) $matches[1]);
    if ($editRecord && auth()->user()->can('update', $editRecord)) {
        $props['editModal'] = [
            'formType' => 'campaigns',
            'modal' => self::data('components.modal', [
                'id' => 'crm-record-edit-modal',
                'marker' => $marker,
                'title' => 'Edit campaign',
                'action' => route('crm.campaigns.update', $editRecord),
                'method' => 'PUT',
                'submit' => 'Save changes',
            ] + get_defined_vars()),
            'fields' => self::data('crm.campaigns._fields', (['record' => $editRecord, 'scope' => $marker]) + get_defined_vars()),
        ];
    }
}
$props['pager'] = self::data('partials.pager', (['paginator' => $records]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'campaign-modal', 'marker' => 'campaign-new', 'title' => 'New campaign', 'action' => route('crm.campaigns.store'), 'submit' => 'Create campaign', 'open' => request()->boolean('new')]));
$props['fields'] = self::data('crm.campaigns._fields', (['record' => $blank, 'scope' => 'campaign-new']) + get_defined_vars());
