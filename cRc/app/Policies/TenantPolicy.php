<?php

namespace App\Policies;

use App\Models\User;

class TenantPolicy
{
    public function manage(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }
}
