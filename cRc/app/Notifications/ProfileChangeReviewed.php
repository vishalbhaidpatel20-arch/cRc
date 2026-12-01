<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** In-app alert for the agent: their profile change was approved or rejected (database channel only). */
class ProfileChangeReviewed extends Notification
{
    public function __construct(
        public string $decision,
        public ?string $adminName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['profile_request' => true, 'decision' => $this->decision, 'reviewed_by' => $this->adminName];
    }
}
