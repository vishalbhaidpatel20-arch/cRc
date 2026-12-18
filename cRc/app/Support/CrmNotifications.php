<?php

namespace App\Support;

use App\Notifications\Crm\CrmActivityReminder;
use App\Notifications\Crm\CrmDealClosed;
use App\Notifications\Crm\CrmPlanReminder;
use App\Notifications\Crm\CrmRecordAssigned;
use App\Notifications\Crm\CrmTeamActivity;
use Carbon\Carbon;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The CRM's own notifications. They share Laravel's `notifications` table with the support desk but are told apart by
 * type: the CRM bell and /crm/notifications show only these, the support desk's bell never shows them.
 */
class CrmNotifications
{
    /** Every CRM notification class. @var list<class-string> */
    public const TYPES = [CrmRecordAssigned::class, CrmActivityReminder::class, CrmDealClosed::class, CrmPlanReminder::class, CrmTeamActivity::class];

    /** Record kind => [label, route of its page]. */
    public const RECORDS = [
        'lead' => ['lead', 'crm.leads.show'],
        'account' => ['account', 'crm.accounts.show'],
        'contact' => ['contact', 'crm.contacts.show'],
        'deal' => ['deal', 'crm.deals.show'],
        'campaign' => ['campaign', 'crm.campaigns.show'],
        'task' => ['task', 'crm.tasks.index'],
        'meeting' => ['meeting', 'crm.meetings.index'],
        'call' => ['call', 'crm.calls.index'],
    ];

    /** @return array{text: string, detail: ?string, tag: string, kind: string, visible: bool} */
    public static function present(DatabaseNotification $n): array
    {
        $d = $n->data;

        return match ($n->type) {
            CrmRecordAssigned::class => [
                'text' => ($d['by'] ?? 'An admin').' gave you the '.(self::RECORDS[$d['record'] ?? ''][0] ?? 'record').' '.($d['name'] ?? ''),
                'detail' => null, 'tag' => 'Assigned', 'kind' => 'assigned', 'visible' => true,
            ],
            CrmActivityReminder::class => [
                'text' => 'Reminder: '.ucfirst($d['kind'] ?? 'task').' "'.($d['title'] ?? '').'"',
                'detail' => ! empty($d['due_at']) ? 'Due '.Carbon::parse($d['due_at'])->diffForHumans() : null,
                'tag' => 'Reminder', 'kind' => 'reminder', 'visible' => true,
            ],
            CrmPlanReminder::class => [
                'text' => 'Reminder: plan "'.($d['title'] ?? '').'"',
                'detail' => ! empty($d['start_at']) ? 'Starts '.Carbon::parse($d['start_at'])->diffForHumans() : null,
                'tag' => 'Reminder', 'kind' => 'reminder', 'visible' => true,
            ],
            CrmTeamActivity::class => [
                'text' => ($d['by'] ?? 'An agent').match ($d['event'] ?? '') {
                    'lead_added' => ' added the lead ',
                    'lead_converted' => ' converted the lead ',
                    default => ' completed the '.($d['record'] ?? 'task').' ',
                }.'"'.($d['name'] ?? '').'"',
                'detail' => null,
                'tag' => match ($d['event'] ?? '') {
                    'lead_added' => 'New lead', 'lead_converted' => 'Converted', default => 'Completed'
                },
                'kind' => ($d['event'] ?? '') === 'lead_added' ? 'assigned' : 'completed', 'visible' => true,
            ],
            CrmDealClosed::class => [
                'text' => ($d['by'] ?? 'An agent').' '.(($d['stage'] ?? '') === 'won' ? 'won' : 'lost').' the deal '.($d['name'] ?? ''),
                'detail' => isset($d['amount']) ? 'Amount '.number_format((float) $d['amount'], 2) : null,
                'tag' => ($d['stage'] ?? '') === 'won' ? 'Won' : 'Lost', 'kind' => ($d['stage'] ?? '') === 'won' ? 'completed' : 'other', 'visible' => true,
            ],
            default => ['text' => 'You have a new CRM notification', 'detail' => null, 'tag' => 'CRM', 'kind' => 'other', 'visible' => true],
        };
    }

    /** Where opening the notification goes. A record the user can no longer see then 404s on its own page. */
    public static function url(DatabaseNotification $n): string
    {
        $d = $n->data;

        return match ($n->type) {
            CrmActivityReminder::class => route('crm.calendar.index', ['day' => Carbon::parse($d['due_at'] ?? 'now')->format('Y-m-d')]),
            CrmTeamActivity::class => ($d['record'] ?? '') === 'lead' ? route('crm.leads.show', $d['id']) : route('crm.activities.show', $d['id']),
            CrmPlanReminder::class => route('crm.calendar.index', ['day' => Carbon::parse($d['start_at'] ?? 'now')->format('Y-m-d')]),
            CrmDealClosed::class => route('crm.deals.show', $d['deal_id']),
            CrmRecordAssigned::class => in_array($d['record'] ?? '', ['task', 'meeting', 'call'], true)
                ? route(self::RECORDS[$d['record']][1])
                : route(self::RECORDS[$d['record'] ?? 'lead'][1], $d['id']),
            default => route('crm.notifications.index'),
        };
    }
}
