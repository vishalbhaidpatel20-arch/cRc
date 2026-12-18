<?php

namespace App\Policies;

use App\Models\CrmCampaign;
use App\Models\User;

/** CRM campaigns: the shared owner rules; members are managed by whoever may edit the campaign. @see CrmCampaign */
class CrmCampaignPolicy extends CrmOwnedPolicy
{
    public function manageMembers(User $user, CrmCampaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }
}
