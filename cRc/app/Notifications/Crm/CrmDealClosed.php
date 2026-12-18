<?php

namespace App\Notifications\Crm;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** CRM: sent to the admins when an agent wins or loses one of their deals. */
class CrmDealClosed extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array{deal_id: int, name: string, stage: string, amount: float, by: string}  $snapshot */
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
