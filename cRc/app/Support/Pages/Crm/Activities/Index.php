<?php

use App\Models\CrmActivity;
use App\Support\UserTime;
use Illuminate\Support\Str;

$props['title'] = ucfirst($slug);
$props['cards'] = self::data('crm.activities._cards', (['current' => $filters['due'] === 'overdue' ? 'overdue' : $filters['status']]) + get_defined_vars());
$props['slug'] = ucfirst($slug);
$props['crmCalendarIndexUrl'] = route('crm.calendar.index');
$props['kind'] = $kind;
$props['crmUrl'] = route('crm.'.$slug.'.index', ['new' => 1]);
$props['kind2'] = $kind === 'task' ? 'a task' : 'a '.$kind;
$props['flash'] = self::data('partials.flash', get_defined_vars());
$props['q'] = $filters['q'];
$props['showStatus'] = (bool) ($filters['status'] !== 'open');
if ($props['showStatus']) {
    $props['status'] = $filters['status'];
}
$props['selected'] = (bool) ($filters['due'] === 'overdue');
$props['selected2'] = (bool) ($filters['due'] === 'today');
$props['selected3'] = (bool) ($filters['due'] === 'week');
$props['showIsNotEmpty'] = (bool) ($owners->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['ownersRows'] = [];
    foreach ($owners as $o) {
        $item1 = [];
        $item1['user_id'] = $o->user_id;
        $item1['selected'] = (bool) ((string) $filters['owner_id'] === (string) $o->user_id);
        $item1['full_name'] = $o->full_name;
        $props['ownersRows'][] = $item1;
    }
}
$props['showKind'] = (bool) ($kind !== 'task');
$props['itemsRows'] = [];
foreach ($items as $a) {
    $item1 = [];
    $item1['crm_activity_id'] = $a->crm_activity_id;
    $item1['formattedDate'] = UserTime::local($a->due_at, $tz)->format('d M Y, H:i');
    $item1['crmActivitiesShowUrl'] = route('crm.activities.show', $a);
    $item1['title'] = $a->title;
    $item1['showBody'] = (bool) ($a->body);
    if ($item1['showBody']) {
        $item1['body'] = Str::limit($a->body, 140);
    }
    $item1['showDeal'] = (bool) ($a->deal);
    if ($item1['showDeal']) {
        $item1['crmDealsShowUrl'] = route('crm.deals.show', $a->deal);
        $item1['name'] = $a->deal->name;
    } else {
        $item1['showContact'] = (bool) ($a->contact);
        if ($item1['showContact']) {
            $item1['crmContactsShowUrl'] = route('crm.contacts.show', $a->contact);
            $item1['name2'] = $a->contact->name;
        } else {
            $item1['showAccount'] = (bool) ($a->account);
            if ($item1['showAccount']) {
                $item1['crmAccountsShowUrl'] = route('crm.accounts.show', $a->account);
                $item1['name3'] = $a->account->name;
            } else {
                $item1['showLead'] = (bool) ($a->lead);
                if ($item1['showLead']) {
                    $item1['crmLeadsShowUrl'] = route('crm.leads.show', $a->lead);
                    $item1['name4'] = $a->lead->name;
                }
            }
        }
    }
    $item1['isOverdue'] = $a->isOverdue() ? 'overdue' : $a->status;
    $item1['isOverdue2'] = $a->isOverdue() ? 'Overdue' : CrmActivity::label($a->status);
    $item1['showOutcome'] = (bool) ($a->outcome);
    if ($item1['showOutcome']) {
        $item1['outcome'] = CrmActivity::label($a->outcome);
    }
    $item1['showKind'] = (bool) ($kind !== 'task');
    if ($item1['showKind']) {
        $item1['duration_minutes'] = $a->duration_minutes;
    }
    $item1['full_name2'] = $a->user?->full_name;
    $item1['canA'] = (bool) (auth()->user()->can('update', $a));
    if ($item1['canA']) {
        $item1['crm_activity_id2'] = $a->crm_activity_id;
        $item1['crm_activity_id3'] = $a->crm_activity_id;
        $item1['crm_activity_id4'] = $a->crm_activity_id;
        $item1['crm_activity_id5'] = $a->crm_activity_id;
    }
    $props['itemsRows'][] = $item1;
}
if (! $props['itemsRows']) {
    $props['kind3'] = $kind !== 'task' ? 7 : 6;
}
$props['itemsRows2'] = [];
foreach ($items as $a) {
    $item1 = [];
    $item1['canA2'] = (bool) (auth()->user()->can('update', $a));
    if ($item1['canA2']) {
        $item1['modal'] = self::data('components.modal', (['id' => 'plan-edit-'.$a->crm_activity_id, 'marker' => 'event-edit-'.$a->crm_activity_id, 'title' => 'Edit '.$kind, 'action' => route('crm.activities.update', $a), 'method' => 'PUT', 'submit' => 'Save changes']));
        $item1['planFields'] = self::data('crm.activities._plan-fields', (['item' => $a, 'scope' => 'event-edit-'.$a->crm_activity_id]) + get_defined_vars());
        $item1['finish'] = self::data('crm.activities._finish', (['item' => $a]) + get_defined_vars());
    }
    $props['itemsRows2'][] = $item1;
}
$props['pager'] = self::data('partials.pager', (['paginator' => $items]) + get_defined_vars());
$props['modal'] = self::data('components.modal', (['id' => 'plan-modal', 'marker' => 'event-new', 'title' => 'Plan '.($kind === 'task' ? 'a task' : 'a '.$kind), 'action' => route('crm.'.$slug.'.store'), 'submit' => 'Plan it', 'open' => request()->boolean('new')]));
$props['planFields'] = self::data('crm.activities._plan-fields', (['item' => new CrmActivity(['kind' => $kind]), 'scope' => 'event-new']) + get_defined_vars());
