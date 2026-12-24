<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;

class TenantAccountProvisioner
{
    public function createPrimaryAdmin(Tenant $tenant, string $name, string $email, string $password): void
    {
        tenancy()->initialize($tenant);

        try {
            User::create([
                'full_name' => $name,
                'email' => $email,
                'password_hash' => $password,
                'role' => User::ROLE_ADMIN,
                'all_companies' => true,
                'is_active' => true,
            ]);
        } finally {
            tenancy()->end();
        }
    }
}
