<?php

namespace Tests\Feature\ListFilterTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function names(string $route, array $query, string $key, string $column): array
{
    return test()->actingAs(test()->admin)->get(route($route, $query))->assertOk()
        ->viewData('context')[$key]->pluck($column)->all();
}

test('companies filter by city and industry', function () {
    Company::factory()->create(['name' => 'A Co', 'city' => 'Surat', 'industry' => 'Textile']);
    Company::factory()->create(['name' => 'B Co', 'city' => 'Surat', 'industry' => 'Food']);
    Company::factory()->create(['name' => 'C Co', 'city' => 'Pune', 'industry' => 'Textile']);
    $list = fn (array $q) => names('companies.index', $q, 'companies', 'name');

    expect($list(['city' => 'Surat']))->toBe(['A Co', 'B Co']);
    expect($list(['industry' => 'Textile']))->toBe(['A Co', 'C Co']);
    expect($list(['city' => 'Surat', 'industry' => 'Textile']))->toBe(['A Co']);
    expect($list(['city' => '', 'industry' => '']))->toBe(['A Co', 'B Co', 'C Co']);
    $this->get(route('companies.index'))->assertSee('All cities')->assertSee('All industries')->assertSee('<option value="Pune"', false);
});

test('an agents dropdowns only name places of companies they can see', function () {
    $agent = User::factory()->agent()->create();
    $mine = Company::factory()->create(['city' => 'Surat', 'industry' => 'Textile']);
    Company::factory()->create(['city' => 'Hidden City', 'industry' => 'Hidden Trade']);
    $this->workAt($agent, $mine);

    $this->actingAs($agent)->get(route('companies.index'))->assertOk()
        ->assertSee('<option value="Surat"', false)->assertDontSee('Hidden City')->assertDontSee('Hidden Trade');
});

test('contacts filter by phone or whatsapp number and by email', function () {
    Contact::factory()->create(['full_name' => 'Asha', 'phone' => '9800011111', 'whatsapp_no' => null, 'email' => 'asha@alpha.example']);
    Contact::factory()->create(['full_name' => 'Bina', 'phone' => '9700022222', 'whatsapp_no' => '9800033333', 'email' => 'bina@beta.example']);
    $list = fn (array $q) => names('contacts.index', $q, 'contacts', 'full_name');

    expect($list(['phone' => '98000']))->toBe(['Asha', 'Bina']);
    expect($list(['phone' => '22222']))->toBe(['Bina']);
    expect($list(['email' => '@alpha']))->toBe(['Asha']);
    expect($list(['email' => '%']))->toBe([]);
    // a typed % is just a character
});

test('contacts filter by when they were last contacted', function () {
    foreach (['Anil' => now()->subMinutes(5), 'Bela' => now()->subDays(3), 'Chetan' => now()->subDays(20), 'Dipa' => now()->subDays(90), 'Esha' => null] as $name => $at) {
        $contact = Contact::factory()->create(['full_name' => $name]);
        DB::table('contacts')->where('contact_id', $contact->contact_id)->update(['last_contacted_at' => $at]);
    }
    $list = fn (string $choice) => names('contacts.index', ['contacted' => $choice], 'contacts', 'full_name');

    expect($list('today'))->toBe(['Anil']);
    expect($list('week'))->toBe(['Anil', 'Bela']);
    expect($list('month'))->toBe(['Anil', 'Bela', 'Chetan']);
    expect($list('older'))->toBe(['Dipa']);
    expect($list('never'))->toBe(['Esha']);
    expect($list('nonsense'))->toHaveCount(5);
    // an unknown choice filters nothing
});
