<?php

namespace Database\Seeders;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmSource;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class CrmDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! tenancy()->initialized || ! app()->environment(['local', 'testing'])) {
            throw new LogicException('CRM demo data can only be seeded in a local or testing tenant context.');
        }

        if (CrmAccount::query()->exists()) {
            return;
        }

        $admin = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->firstOrFail();

        $source = CrmSource::query()->firstOrCreate(
            ['name' => 'Demo Website'],
            ['is_active' => true],
        );

        for ($number = 1; $number <= 3; $number++) {
            $account = CrmAccount::factory()->ownedBy($admin)->create([
                'email' => "account{$number}@demo.test",
            ]);

            CrmContact::factory()->ownedBy($admin)->create([
                'crm_account_id' => $account->crm_account_id,
                'email' => "crm-contact{$number}@demo.test",
            ]);

            CrmDeal::factory()->ownedBy($admin)->create([
                'crm_account_id' => $account->crm_account_id,
            ]);
        }

        for ($number = 1; $number <= 5; $number++) {
            $lead = CrmLead::factory()->ownedBy($admin)->create([
                'crm_source_id' => $source->crm_source_id,
                'email' => "lead{$number}@demo.test",
            ]);

            CrmActivity::factory()->create([
                'crm_lead_id' => $lead->crm_lead_id,
                'user_id' => $admin->user_id,
            ]);
        }

        for ($number = 1; $number <= 3; $number++) {
            CrmActivity::factory()->planned('task')->create([
                'user_id' => $admin->user_id,
            ]);
        }
    }
}
