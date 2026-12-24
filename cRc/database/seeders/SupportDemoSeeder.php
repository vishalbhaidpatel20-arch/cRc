<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class SupportDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! tenancy()->initialized || ! app()->environment(['local', 'testing'])) {
            throw new LogicException('Support demo data can only be seeded in a local or testing tenant context.');
        }

        if (Company::query()->exists()) {
            return;
        }

        $admin = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->firstOrFail();

        for ($number = 1; $number <= 3; $number++) {
            $company = Company::factory()->create([
                'email' => "company{$number}@demo.test",
            ]);

            $contact = Contact::factory()->create([
                'company_id' => $company->company_id,
                'email' => "contact{$number}@demo.test",
            ]);

            Ticket::factory()->assignedTo($admin)->create([
                'contact_id' => $contact->contact_id,
                'company_id' => $company->company_id,
            ]);
        }
    }
}
