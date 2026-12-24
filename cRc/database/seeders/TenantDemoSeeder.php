<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use LogicException;

class TenantDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! tenancy()->initialized) {
            throw new LogicException('Tenant demo seeders must run inside a tenant context.');
        }

        $plan = tenant('plan') ?: 'complete';

        if (! in_array($plan, ['support', 'crm', 'complete'], true)) {
            throw new LogicException("Unknown tenant plan: {$plan}");
        }

        if (in_array($plan, ['support', 'complete'], true)) {
            $this->call(SupportDemoSeeder::class);
        }

        if (in_array($plan, ['crm', 'complete'], true)) {
            $this->call(CrmDemoSeeder::class);
        }
    }
}
