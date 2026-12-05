<?php

use App\Models\Company;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('the list page has the popup with all fields for admins', function () {
    $this->actingAs($this->admin)->get(route('companies.index'))->assertOk()
        ->assertSee('<dialog id="company-modal"', false)
        ->assertSee('id="new-company-link"', false)
        ->assertSee('action="'.route('companies.store').'"', false)
        ->assertSee('name="_modal" value="company"', false)
        ->assertSee('name="name"', false)->assertSee('name="industry"', false)
        ->assertSee('name="email"', false)->assertSee('name="phone"', false)->assertSee('name="city"', false)
        ->assertSee('Create company')
        ->assertSee('is generated automatically');
});

test('the new company link still points at the stand alone page without javascript', function () {
    $this->actingAs($this->admin)->get(route('companies.index'))
        ->assertSee('href="'.route('companies.create').'"', false);

    $this->get(route('companies.create'))->assertOk()->assertSee('New company')->assertSee('name="industry"', false);
});

test('agents get neither the button nor the popup', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('companies.index'))->assertOk()
        ->assertDontSee('company-modal')->assertDontSee('+ New company')->assertDontSee('new-company-link');
});

test('creating from the popup lands on the list with the company highlighted', function () {
    $response = $this->actingAs($this->admin)->post(route('companies.store'), [
        'name' => 'Popup Traders', 'industry' => 'Retail', 'city' => 'Pune', '_modal' => 'company',
    ]);

    $company = Company::where('name', 'Popup Traders')->firstOrFail();
    $response->assertRedirect(route('companies.index'))
        ->assertSessionHas('highlight', $company->company_id)
        ->assertSessionHas('status', "Company Popup Traders created ({$company->company_code}).");

    $this->get(route('companies.index'))->assertOk()
        ->assertSee('Popup Traders')->assertSee($company->company_code)->assertSee('Retail')->assertSee('Pune')
        ->assertSee('class="row-new"', false)->assertSee('>New<', false)
        ->assertSee("Company Popup Traders created ({$company->company_code}).");
});

test('the highlight goes away on the next visit', function () {
    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'One Shot Ltd']);

    $this->get(route('companies.index'))->assertSee('class="row-new"', false);
    $this->get(route('companies.index'))->assertDontSee('class="row-new"', false)->assertDontSee('created (')->assertSee('One Shot Ltd');
});

test('a company that sorts onto a later page is shown on that page', function () {
    foreach (range(1, 25) as $i) {
        Company::factory()->create(['name' => sprintf('Alpha %02d', $i)]);
    }

    $response = $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Zulu Last Company']);

    $response->assertRedirect(route('companies.index', ['page' => 2]));
    $this->get(route('companies.index', ['page' => 2]))->assertSee('Zulu Last Company')->assertSee('class="row-new"', false);
});

test('a company that sorts first stays on page one', function () {
    foreach (range(1, 25) as $i) {
        Company::factory()->create(['name' => sprintf('Mid %02d', $i)]);
    }

    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'AAA First Company'])
        ->assertRedirect(route('companies.index'));
    $this->get(route('companies.index'))->assertSee('AAA First Company');
});

test('page boundary is exact', function () {
    // 19 companies before the new one: it is the 20th row, still page 1. With 20 before it, page 2.
    foreach (range(1, 19) as $i) {
        Company::factory()->create(['name' => sprintf('Before %02d', $i)]);
    }
    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Zzz Twentieth'])->assertRedirect(route('companies.index'));

    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Zzz Twenty First'])
        ->assertRedirect(route('companies.index', ['page' => 2]));
});

test('inactive companies do not push the new one onto a later page', function () {
    foreach (range(1, 30) as $i) {
        Company::factory()->inactive()->create(['name' => sprintf('Dormant %02d', $i)]);
    }

    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Zzz Fresh'])->assertRedirect(route('companies.index'));
});

test('a failed submit returns to the list and reopens the popup with errors and input', function () {
    Company::factory()->create(['name' => 'Taken Name']);

    $this->actingAs($this->admin)->from(route('companies.index'))
        ->post(route('companies.store'), ['name' => 'Taken Name', 'city' => 'Rajkot', 'email' => 'not-an-email', '_modal' => 'company'])
        ->assertRedirect(route('companies.index'));

    $html = $this->get(route('companies.index'))->assertOk()->getContent();

    $this->assertStringContainsString('has already been taken', $html);
    $this->assertStringContainsString('value="Taken Name"', $html);
    $this->assertStringContainsString('value="Rajkot"', $html);

    // The dialog is only marked data-open (its script and partial.js then show it) for a failed pop-up submit.
    expect($html)->toMatch('/<dialog id="company-modal"[^>]*\bdata-open\b/');
    $this->assertDatabaseCount('companies', 1);
});

test('the popup is not reopened on a normal visit or for other forms', function () {
    $html = $this->actingAs($this->admin)->get(route('companies.index'))->getContent();
    $this->assertDoesNotMatchRegularExpression('/open\(\);\s*\/\/ the pop-up was submitted/', $html);

    // Errors from a different form (no _modal marker) must not pop the dialog open.
    $this->from(route('companies.index'))->post(route('companies.store'), ['name' => '']);
    $this->assertDoesNotMatchRegularExpression('/open\(\);\s*\/\/ the pop-up was submitted/', $this->get(route('companies.index'))->getContent());
});

test('validation rules still apply to the popup', function () {
    $this->actingAs($this->admin);

    foreach ([
        ['name' => ''], ['name' => str_repeat('x', 151)], ['name' => 'Ok', 'email' => 'nope'],
        ['name' => 'Ok', 'phone' => str_repeat('1', 31)], ['name' => 'Ok', 'city' => str_repeat('c', 81)],
        ['name' => 'Ok', 'industry' => str_repeat('i', 101)],
    ] as $bad) {
        $this->post(route('companies.store'), $bad + ['_modal' => 'company'])->assertSessionHasErrors(array_key_first($bad) === 'name' && ($bad['name'] ?? 'x') !== 'Ok' ? 'name' : array_key_last($bad));
    }

    $this->assertDatabaseCount('companies', 0);
});

test('agents cannot post to create a company even with the popup marker', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->post(route('companies.store'), ['name' => 'Sneaky Co', '_modal' => 'company'])->assertForbidden();

    $this->assertDatabaseMissing('companies', ['name' => 'Sneaky Co']);
});

test('the code is generated and the marker is not saved', function () {
    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Coded Co', '_modal' => 'company', 'company_code' => 'HACK', 'is_active' => 0]);

    $company = Company::where('name', 'Coded Co')->firstOrFail();
    expect($company->company_code)->toBe(sprintf('CMP%03d', $company->company_id));
    expect($company->is_active)->toBeTrue();
});

test('the stand alone form still works and also returns to the list', function () {
    $this->actingAs($this->admin)->post(route('companies.store'), ['name' => 'Fallback Co'])
        ->assertRedirect(route('companies.index'));
    $this->get(route('companies.index'))->assertSee('Fallback Co');
});

test('editing a company is unchanged', function () {
    $company = Company::factory()->create(['name' => 'Before Edit']);

    $this->actingAs($this->admin)->put(route('companies.update', $company), ['name' => 'After Edit'])
        ->assertRedirect(route('companies.show', $company));
    expect($company->fresh()->name)->toBe('After Edit');
});
