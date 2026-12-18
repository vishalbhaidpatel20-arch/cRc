<?php

namespace App\Notifications\Crm;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * CRM: "an admin gave you a lead / account / contact / deal / task...". Holds a plain snapshot (no model), so the queued
 * copy never depends on who is signed in. Shown only in the CRM bell (App\Support\CrmNotifications).
 */
class CrmRecordAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array{record: string, id: int, name: string, by: string}  $snapshot */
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
