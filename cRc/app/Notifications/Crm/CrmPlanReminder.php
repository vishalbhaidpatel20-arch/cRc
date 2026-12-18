<?php

namespace App\Notifications\Crm;

use App\Models\CalendarEvent;
use Illuminate\Notifications\Notification;

/**
 * "Your plan starts soon" for a personal plan tagged CRM (pink). Same data as the support desk's EventReminder, but a
 * CRM type, so it shows in the CRM bell and on /crm/notifications and never in the support desk's bell.
 */
class CrmPlanReminder extends Notification
{
    public function __construct(public CalendarEvent $event) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => $this->event->event_id,
            'title' => $this->event->title,
            'start_at' => $this->event->start_at->copy()->utc()->toIso8601String(),
            'all_day' => (bool) $this->event->all_day,
        ];
    }
}
