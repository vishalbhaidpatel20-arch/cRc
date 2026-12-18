<?php

namespace App\Policies;

use App\Models\CrmAccount;

/** CRM accounts: the shared owner rules (CrmOwnedPolicy); deactivated, never deleted. @see CrmAccount */
class CrmAccountPolicy extends CrmOwnedPolicy {}
