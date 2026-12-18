<?php

namespace App\Notifications\Crm;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * CRM, to the admins: something an agent did. A lead was added, a lead was converted, or a task, meeting or call was
 * completed. Holds a plain snapshot (no model), like the other CRM notifications (App\Services\CrmNotifier).
 */
class CrmTeamActivity extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array{event: string, record: string, id: int, name: string, by: string}  $snapshot event: lead_added | lead_converted | work_done */
    public function __construct(public array $snapshot)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->snapshot;
    }
}
