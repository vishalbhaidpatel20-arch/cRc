<?php

use App\Models\CrmLead;
use App\Support\UserTime;

$props['title'] = $lead->name;
$canLog = auth()->user()->can('logActivity', $lead);
$tz = UserTime::zone(request());
$props['cards'] = self::data('crm.leads._cards', (['current' => $lead->isConverted() ? 'converted' : $lead->status]) + get_defined_vars());
$props['name'] = $lead->name;
$props['listUrl'] = route('crm.leads.index');
$props['previousLeadUrl'] = $adjacentLeads[0] ? route('crm.leads.show', $adjacentLeads[0]->crm_lead_id) : null;
$props['nextLeadUrl'] = $adjacentLeads[1] ? route('crm.leads.show', $adjacentLeads[1]->crm_lead_id) : null;
$props['canAssign'] = auth()->user()->can('reassign', $lead);
if ($props['canAssign']) {
    $props['assignUrl'] = route('crm.leads.assign', $lead);
    $props['ownersRows'] = [];
    foreach ($formOwners as $owner) {
        $props['ownersRows'][] = ['id' => $owner->user_id, 'name' => $owner->full_name, 'selected' => $owner->user_id === $lead->owner_id];
    }
}
$props['status'] = $lead->status;
$props['status2'] = CrmLead::statusLabel($lead->status);
$props['showIsConverted'] = (bool) ($lead->isConverted());
$props['showIsActive'] = (bool) (! ($lead->is_active));
$props['showCanLog'] = (bool) ($canLog);
if ($props['showCanLog']) {
    $props['crmLeadsShowUrl'] = route('crm.leads.show', $lead);
}
$props['canLead'] = (bool) (auth()->user()->can('convert', $lead));
if ($props['canLead']) {
    $props['crmLeadsShowUrl2'] = route('crm.leads.show', $lead);
}
$props['canLead2'] = (bool) (auth()->user()->can('update', $lead));
if ($props['canLead2']) {
    $props['crm_lead_id'] = $lead->crm_lead_id;
    $props['crmLeadsEditUrl'] = route('crm.leads.edit', $lead);
}
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['showIsConverted2'] = (bool) ($lead->isConverted());
if ($props['showIsConverted2']) {
    $props['formattedDate'] = UserTime::local($lead->converted_at, $tz)->format('d M Y');
    $props['showConvertedAccount'] = (bool) ($lead->convertedAccount);
    if ($props['showConvertedAccount']) {
        $props['crmAccountsShowUrl'] = route('crm.accounts.show', $lead->convertedAccount);
        $props['name2'] = $lead->convertedAccount->name;
    }
    $props['showConvertedContact'] = (bool) ($lead->convertedContact);
    if ($props['showConvertedContact']) {
        $props['crmContactsShowUrl'] = route('crm.contacts.show', $lead->convertedContact);
        $props['name3'] = $lead->convertedContact->name;
    }
    $props['showConvertedDeal'] = (bool) ($lead->convertedDeal);
    if ($props['showConvertedDeal']) {
        $props['crmDealsShowUrl'] = route('crm.deals.show', $lead->convertedDeal);
        $props['name4'] = $lead->convertedDeal->name;
    }
} else {
    $props['showIsClosed'] = (bool) ($lead->isClosed());
    if ($props['showIsClosed']) {
        $props['status3'] = strtolower(CrmLead::statusLabel($lead->status));
    } else {
        $props['showStatus'] = (bool) ($lead->status !== 'qualified');
    }
}
$props['company_name'] = $lead->company_name ?: '—';
$props['showEmail'] = (bool) ($lead->email);
if ($props['showEmail']) {
    $props['email'] = $lead->email;
    $props['email2'] = $lead->email;
} else {
}
$props['showPhone'] = (bool) ($lead->phone);
if ($props['showPhone']) {
    $props['phone'] = $lead->phone;
    $props['phone2'] = $lead->phone;
} else {
}
$props['name5'] = $lead->source?->name ?? '—';
$props['showCampaign'] = (bool) ($lead->campaign);
if ($props['showCampaign']) {
    $props['crmCampaignsShowUrl'] = route('crm.campaigns.show', $lead->campaign);
    $props['name6'] = $lead->campaign->name;
} else {
}
$props['score'] = $lead->score;
$props['full_name'] = $lead->owner?->full_name;
$props['formattedDate2'] = $lead->created_at?->format('d M Y');
$props['showIsEmpty'] = (bool) (in_array('lost', CrmLead::NEEDS_ACTIVITY, true) && ! $lead->isClosed() && $activities->isEmpty());
$props['activitiesRows'] = [];
foreach ($activities as $a) {
    $item1 = [];
    $eventDate = UserTime::local($a->occurred_at ?? $a->due_at, $tz);
    $item1['id'] = $a->crm_activity_id;
    $item1['type'] = $a->kind;
    $item1['status'] = $a->status;
    $item1['planned'] = $a->due_at !== null;
    $item1['url'] = $a->due_at ? route('crm.activities.show', $a) : null;
    $item1['statusLabel'] = ucfirst($a->status);
    $item1['status'] = ucfirst($a->status);
    $item1['formattedDate'] = $eventDate->format('d M Y, H:i');
    $item1['dateLabel'] = $eventDate->format('d/m/Y');
    $item1['timeLabel'] = $eventDate->format('h:i A');
    $item1['sortKey'] = $eventDate->getTimestamp();
    $item1['kind'] = ucfirst($a->kind);
    $item1['title'] = $a->title ? $a->title.($a->body ? ': ' : '') : '';
    $item1['body'] = $a->body;
    $item1['full_name'] = $a->user?->full_name;
    $item1['owner'] = $a->user?->full_name;
    $props['activitiesRows'][] = $item1;
}
$props['showCanLog2'] = (bool) ($canLog);
if ($props['showCanLog2']) {
    $props['modal'] = self::data('components.modal', (['id' => 'activity-modal', 'marker' => 'lead-activity', 'title' => 'Log activity', 'action' => route('crm.leads.activities.store', $lead), 'submit' => 'Log activity', 'note' => 'What was done with this lead. Activities cannot be edited or deleted later.']));
    $active = old('_modal') === 'lead-activity';
    $props['kindsRows'] = [];
    foreach ($kinds as $k) {
        $item1 = [];
        $item1['k'] = $k;
        $item1['selected'] = (bool) (($active ? old('kind') : 'call') === $k);
        $item1['k2'] = ucfirst($k);
        $props['kindsRows'][] = $item1;
    }
    $props['showKind'] = (bool) ($active && $errors->has('kind'));
    if ($props['showKind']) {
        $props['kind'] = $errors->first('kind');
    }
    $props['active'] = $active ? old('body') : '';
    $props['showBody'] = (bool) ($active && $errors->has('body'));
    if ($props['showBody']) {
        $props['body'] = $errors->first('body');
    }
    $props['active2'] = $active ? old('occurred_at') : '';
    $props['showOccurredAt'] = (bool) ($active && $errors->has('occurred_at'));
    if ($props['showOccurredAt']) {
        $props['occurred_at'] = $errors->first('occurred_at');
    }
}
$props['canLead3'] = (bool) (auth()->user()->can('convert', $lead));
if ($props['canLead3']) {
    $props['modal2'] = self::data('components.modal', (['id' => 'convert-modal', 'marker' => 'lead-convert', 'title' => 'Convert lead', 'action' => route('crm.leads.convert', $lead), 'submit' => 'Convert', 'note' => 'The lead becomes a contact at an account, and optionally a deal. This cannot be undone.']));
    $cv = old('_modal') === 'lead-convert';
    $co = fn ($k, $d = '') => $cv ? old($k, $d) : $d;
    $ce = fn ($k) => $cv ? $errors->first($k) : '';
    $props['selected'] = (bool) ($co('account_mode', 'new') === 'new');
    $props['selected2'] = (bool) ($co('account_mode') === 'existing');
    $props['disabled'] = (bool) ($convertAccounts->isEmpty());
    $props['company_name2'] = $co('account_name', $lead->company_name ?: $lead->name);
    $props['showAccountName'] = (bool) ($ce('account_name'));
    if ($props['showAccountName']) {
        $props['account_name'] = $ce('account_name');
    }
    $props['convertAccountsRows'] = [];
    foreach ($convertAccounts as $a) {
        $item1 = [];
        $item1['crm_account_id'] = $a->crm_account_id;
        $item1['selected2'] = (bool) ((string) $co('crm_account_id') === (string) $a->crm_account_id);
        $item1['name'] = $a->name;
        $props['convertAccountsRows'][] = $item1;
    }
    $props['showCrmAccountId'] = (bool) ($ce('crm_account_id'));
    if ($props['showCrmAccountId']) {
        $props['crm_account_id'] = $ce('crm_account_id');
    }
    $props['name7'] = $co('contact_name', $lead->name);
    $props['showContactName'] = (bool) ($ce('contact_name'));
    if ($props['showContactName']) {
        $props['contact_name'] = $ce('contact_name');
    }
    $props['email3'] = $co('contact_email', $lead->email);
    $props['showContactEmail'] = (bool) ($ce('contact_email'));
    if ($props['showContactEmail']) {
        $props['contact_email'] = $ce('contact_email');
    }
    $props['phone3'] = $co('contact_phone', $lead->phone);
    $props['checked'] = (bool) ($cv ? old('create_deal') : true);
    $props['company_name3'] = $co('deal_name', ($lead->company_name ?: $lead->name).' deal');
    $props['showDealName'] = (bool) ($ce('deal_name'));
    if ($props['showDealName']) {
        $props['deal_name'] = $ce('deal_name');
    }
    $props['deal_amount'] = $co('deal_amount', 0);
    $props['showDealAmount'] = (bool) ($ce('deal_amount'));
    if ($props['showDealAmount']) {
        $props['deal_amount2'] = $ce('deal_amount');
    }
    $props['deal_expected_close'] = $co('deal_expected_close');
    $props['showLead'] = (bool) ($ce('lead'));
    if ($props['showLead']) {
        $props['lead'] = $ce('lead');
    }
}
$props['canLead4'] = (bool) (auth()->user()->can('update', $lead));
if ($props['canLead4']) {
    $props['modal3'] = self::data('components.modal', (['id' => 'lead-edit-'.$lead->crm_lead_id, 'marker' => 'lead-edit-'.$lead->crm_lead_id, 'title' => 'Edit lead', 'action' => route('crm.leads.update', $lead), 'method' => 'PUT', 'submit' => 'Save changes']));
    $props['fields'] = self::data('crm.leads._fields', (['lead' => $lead, 'scope' => 'lead-edit-'.$lead->crm_lead_id]) + get_defined_vars());
}
