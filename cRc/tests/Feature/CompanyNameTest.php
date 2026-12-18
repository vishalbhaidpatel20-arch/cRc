<?php

namespace Tests\Feature\CompanyNameTest;

use App\Models\User;

test('admins and agents belong to Enjay IT Solutions Limited, shown on the profile, the users pages and the footer', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();

    expect($admin->companyName())->toBe('Enjay IT Solutions Limited')->and($agent->companyName())->toBe('Enjay IT Solutions Limited');

    $this->actingAs($agent)->get(route('account.show'))->assertOk()->assertSee('data-region="company">Enjay IT Solutions Limited', false)
        ->assertSee('Enjay IT Solutions Limited. All rights reserved.');

    $this->app['auth']->forgetGuards();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('<th>Company</th>', false)->assertSee('Enjay IT Solutions Limited');
    $this->get(route('admin.users.show', $agent))->assertOk()->assertSee('<dt>Company</dt><dd>Enjay IT Solutions Limited</dd>', false);
});

test('the company name comes from one setting', function () {
    config(['crc.company_name' => 'Another Company Pvt Ltd']);

    expect(User::factory()->agent()->create()->companyName())->toBe('Another Company Pvt Ltd');
});
