<?php

namespace App\Policies;

use App\Models\CrmContact;

/** CRM contacts: the shared owner rules (CrmOwnedPolicy); deactivated, never deleted. @see CrmContact */
class CrmContactPolicy extends CrmOwnedPolicy {}
