<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/** In-app alert for admins: an agent wants to change their profile (database channel only). */
class ProfileChangeRequested extends Notification
{
    public function __construct(public User $agent) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['profile_request' => true, 'agent_name' => $this->agent->full_name];
    }
}
