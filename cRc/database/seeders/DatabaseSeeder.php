<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use LogicException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! tenancy()->initialized) {
            throw new LogicException('Run tenant demo data with tenants:seed.');
        }

        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Demo data can only be seeded locally or in testing.');
        }

        $this->call(TenantDemoSeeder::class);
    }
}
