<?php

namespace App\Support;

use App\Models\User;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;

/** The pickers of the "plan a task / meeting / call" form, used by those pages and the CRM calendar. */
class CrmPickers
{
    public function __construct(
        private readonly CrmLeadRepository $leads,
        private readonly CrmAccountRepository $accounts,
        private readonly CrmContactRepository $contacts,
        private readonly CrmDealRepository $deals,
    ) {}

    /** Records the user can see (each repository goes through its owner scope), plus owners for admins. */
    public function forPlanForm(User $user): array
    {
        return [
            'pickLeads' => $this->leads->pickList(),
            'pickAccounts' => $this->accounts->pickList(),
            'pickContacts' => $this->contacts->pickList(),
            'pickDeals' => $this->deals->pickList(),
            'formOwners' => $user->isAdmin() ? $this->leads->owners() : collect(),
        ];
    }
}
