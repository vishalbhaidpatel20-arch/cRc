<?php

namespace Tests\Unit\Models\CompanyTest;

use App\Models\Company;
use App\Models\Contact;
use Illuminate\Support\Carbon;

function company(array $attrs = []): Company
{
    return Company::factory()->create(array_merge([
        'name' => 'Plain Name', 'company_code' => 'CMP001', 'city' => 'Plainville', 'industry' => 'Plainwork',
    ], $attrs));
}

function decoy(): Company
{
    return company(['name' => 'Decoy', 'company_code' => 'CMP002']);
}

test('search matches name', function () {
    $hit = company(['name' => 'Zebra Traders']);
    decoy();

    expect(Company::search('Zebra')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('search matches code', function () {
    $hit = company(['company_code' => 'XYZ123']);
    decoy();

    expect(Company::search('XYZ123')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('search matches city', function () {
    $hit = company(['city' => 'Rajkot']);
    decoy();

    expect(Company::search('Rajkot')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('search matches industry', function () {
    $hit = company(['industry' => 'Textiles']);
    decoy();

    expect(Company::search('Textiles')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('search is case insensitive', function () {
    company(['name' => 'Zebra Traders']);

    expect(Company::search('zEBRA')->get())->toHaveCount(1);
});

test('search trims the term', function () {
    company(['name' => 'Zebra Traders']);

    expect(Company::search('  Zebra  ')->get())->toHaveCount(1);
});

test('blank term returns everything', function () {
    company();
    decoy();

    expect(Company::search('')->get())->toHaveCount(2);
    expect(Company::search('   ')->get())->toHaveCount(2);
});

test('null term returns everything', function () {
    company();
    decoy();

    expect(Company::search(null)->get())->toHaveCount(2);
});

test('percent is treated literally', function () {
    company();
    $hit = company(['name' => '50% Off Ltd', 'company_code' => 'CMP002']);

    expect(Company::search('%')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('underscore is treated literally', function () {
    company(['name' => 'Abc Corp']);
    $hit = company(['name' => 'A_c Corp', 'company_code' => 'CMP002']);

    expect(Company::search('A_c')->pluck('company_id')->all())->toBe([$hit->company_id]);
});

test('search without match returns nothing', function () {
    company();

    expect(Company::search('nothing-like-this')->get())->toHaveCount(0);
});

test('contacts relation returns only own contacts', function () {
    $company = company();
    $other = decoy();
    Contact::factory()->count(2)->create(['company_id' => $company->company_id]);
    Contact::factory()->create(['company_id' => $other->company_id]);

    expect($company->contacts)->toHaveCount(2);
    $this->assertContainsOnlyInstancesOf(Contact::class, $company->contacts);
});

test('is active is cast to boolean', function () {
    expect(Company::factory()->create(['is_active' => 0])->fresh()->is_active)->toBeFalse();
    expect(Company::factory()->create()->fresh()->is_active)->toBeTrue();
});

test('created at is cast to carbon', function () {
    expect(Company::factory()->create()->fresh()->created_at)->toBeInstanceOf(Carbon::class);
});
