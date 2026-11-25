<?php

namespace Tests\Unit\Repositories;

use App\Models\Company;
use App\Models\Contact;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\EloquentCompanyRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The company repository: the interface is bound, and each method returns what the controller used to query. */
class CompanyRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function repo(): CompanyRepository
    {
        return app(CompanyRepository::class);
    }

    public function test_the_interface_is_bound_to_the_eloquent_class(): void
    {
        $this->assertInstanceOf(EloquentCompanyRepository::class, $this->repo());
    }

    public function test_listing_filters_by_status_and_search_and_counts_active_contacts(): void
    {
        $on = Company::factory()->create(['name' => 'Alpha Co', 'is_active' => true]);
        Company::factory()->create(['name' => 'Beta Co', 'is_active' => false]);
        Contact::factory()->create(['company_id' => $on->company_id, 'is_active' => true]);
        Contact::factory()->create(['company_id' => $on->company_id, 'is_active' => false]);

        $active = $this->repo()->listing(null, 'active', 20);
        $this->assertSame(['Alpha Co'], $active->pluck('name')->all());
        $this->assertSame(1, $active->first()->contacts_count);

        $this->assertSame(['Beta Co'], $this->repo()->listing(null, 'inactive', 20)->pluck('name')->all());
        $this->assertSame(['Alpha Co', 'Beta Co'], $this->repo()->listing(null, 'all', 20)->pluck('name')->all());
        $this->assertSame(['Beta Co'], $this->repo()->listing('Beta', 'all', 20)->pluck('name')->all());
    }

    public function test_create_with_code_sets_the_cmp_code_from_the_new_id(): void
    {
        $company = $this->repo()->createWithCode(['name' => 'Gamma Co']);

        $this->assertSame(sprintf('CMP%03d', $company->company_id), $company->fresh()->company_code);
        $this->assertTrue($company->isActive());
    }

    public function test_contacts_of_lists_the_primary_first(): void
    {
        $company = Company::factory()->create();
        Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Aaron', 'is_primary' => false]);
        Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Zed', 'is_primary' => true]);

        $this->assertSame(['Zed', 'Aaron'], $this->repo()->contactsOf($company)->pluck('full_name')->all());
    }

    public function test_page_of_counts_the_active_companies_before_the_name(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $name) {
            Company::factory()->create(['name' => $name.' Co', 'is_active' => true]);
        }

        $this->assertSame(1, $this->repo()->pageOf('B Co', 2));
        $this->assertSame(2, $this->repo()->pageOf('C Co', 2));
        $this->assertSame(3, $this->repo()->pageOf('E Co', 2));
    }

    public function test_update_changes_the_row(): void
    {
        $company = Company::factory()->create(['name' => 'Old Name']);

        $this->repo()->update($company, ['name' => 'New Name']);

        $this->assertSame('New Name', $company->fresh()->name);
    }
}
