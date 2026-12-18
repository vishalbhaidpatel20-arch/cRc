<?php

namespace App\Policies;

use App\Models\CrmDeal;
use Illuminate\Database\Eloquent\Model;

/** CRM deals: the shared owner rules; a won or lost deal is final and read-only. */
class CrmDealPolicy extends CrmOwnedPolicy
{
    /** @param  CrmDeal  $record */
    protected function isReadOnly(Model $record): bool
    {
        return $record->isClosed();
    }
}
