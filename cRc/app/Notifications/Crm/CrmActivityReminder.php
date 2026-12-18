<?php

namespace App\Notifications\Crm;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** CRM: "your task / meeting / call is due soon", sent once when its reminder time arrives (App\Services\CrmReminders). */
class CrmActivityReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array{activity_id: int, kind: string, title: string, due_at: string}  $snapshot */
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
