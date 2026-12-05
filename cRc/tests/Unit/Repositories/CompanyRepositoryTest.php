<?php

namespace Tests\Unit\Repositories\CompanyRepositoryTest;

use App\Models\Company;
use App\Models\Contact;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\EloquentCompanyRepository;

function repo(): CompanyRepository
{
    return app(CompanyRepository::class);
}

test('the interface is bound to the eloquent class', function () {
    expect(repo())->toBeInstanceOf(EloquentCompanyRepository::class);
});

test('listing filters by status and search and counts active contacts', function () {
    $on = Company::factory()->create(['name' => 'Alpha Co', 'is_active' => true]);
    Company::factory()->create(['name' => 'Beta Co', 'is_active' => false]);
    Contact::factory()->create(['company_id' => $on->company_id, 'is_active' => true]);
    Contact::factory()->create(['company_id' => $on->company_id, 'is_active' => false]);

    $active = repo()->listing(null, 'active', 20);
    expect($active->pluck('name')->all())->toBe(['Alpha Co']);
    expect($active->first()->contacts_count)->toBe(1);

    expect(repo()->listing(null, 'inactive', 20)->pluck('name')->all())->toBe(['Beta Co']);
    expect(repo()->listing(null, 'all', 20)->pluck('name')->all())->toBe(['Alpha Co', 'Beta Co']);
    expect(repo()->listing('Beta', 'all', 20)->pluck('name')->all())->toBe(['Beta Co']);
});

test('create with code sets the cmp code from the new id', function () {
    $company = repo()->createWithCode(['name' => 'Gamma Co']);

    expect($company->fresh()->company_code)->toBe(sprintf('CMP%03d', $company->company_id));
    expect($company->isActive())->toBeTrue();
});

test('contacts of lists the primary first', function () {
    $company = Company::factory()->create();
    Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Aaron', 'is_primary' => false]);
    Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Zed', 'is_primary' => true]);

    expect(repo()->contactsOf($company)->pluck('full_name')->all())->toBe(['Zed', 'Aaron']);
});

test('page of counts the active companies before the name', function () {
    foreach (['A', 'B', 'C', 'D', 'E'] as $name) {
        Company::factory()->create(['name' => $name.' Co', 'is_active' => true]);
    }

    expect(repo()->pageOf('B Co', 2))->toBe(1);
    expect(repo()->pageOf('C Co', 2))->toBe(2);
    expect(repo()->pageOf('E Co', 2))->toBe(3);
});

test('update changes the row', function () {
    $company = Company::factory()->create(['name' => 'Old Name']);

    repo()->update($company, ['name' => 'New Name']);

    expect($company->fresh()->name)->toBe('New Name');
});
