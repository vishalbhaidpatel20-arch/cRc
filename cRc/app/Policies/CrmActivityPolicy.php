<?php

namespace App\Policies;

use App\Models\CrmActivity;
use App\Models\User;

/**
 * CRM activities (second line of defence behind the activity scope in App\Support\CrmAccess).
 * Seen by admins, by the person it is for, and by the owner of any record it is linked to. Only OPEN planned work can be
 * changed (edited, done, cancelled); done and cancelled entries are final. Nothing is ever deleted.
 */
class CrmActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CrmActivity $activity): bool
    {
        if ($user->isAdmin() || $activity->user_id === $user->user_id) {
            return true;
        }

        // Only the owners are needed (one small query per link that is set and not loaded yet).
        $activity->loadMissing(collect(['lead' => 'crm_lead_id', 'account' => 'crm_account_id', 'contact' => 'crm_contact_id', 'deal' => 'crm_deal_id'])
            ->filter(fn ($key) => $activity->{$key} !== null)->map(fn ($key, $relation) => $relation.':'.$key.',owner_id')->values()->all());

        foreach (['lead', 'account', 'contact', 'deal'] as $link) {
            if ($activity->{$link} !== null && $activity->{$link}->owner_id === $user->user_id) {
                return true;
            }
        }

        return false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, CrmActivity $activity): bool
    {
        return $activity->isOpen() && $this->view($user, $activity);
    }

    /** Planning work for someone else is admin only. */
    public function reassign(User $user, ?CrmActivity $activity = null): bool
    {
        return $user->isAdmin();
    }
}
