<?php

namespace App\Policies;

use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** CRM leads: the shared owner rules; a lost or converted lead is final and read-only. */
class CrmLeadPolicy extends CrmOwnedPolicy
{
    /** Logging a call, email, meeting or note: whoever may see the lead, while it is still open. */
    public function logActivity(User $user, CrmLead $lead): bool
    {
        return $this->update($user, $lead);
    }

    /** Turning a qualified lead into an account, contact and (optionally) a deal. */
    public function convert(User $user, CrmLead $lead): bool
    {
        return $this->view($user, $lead) && $lead->canBeConverted();
    }

    /** @param  CrmLead  $record */
    protected function isReadOnly(Model $record): bool
    {
        return $record->isClosed();
    }
}
