<?php

namespace Tests\Feature\AgentManagementTest;

use App\Models\Company;
use App\Models\User;

function payload(array $over = []): array
{
    return array_merge([
        'full_name' => 'New Agent',
        'email' => 'new.agent@example.com',
        'phone' => '9000000099',
        'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1',
        'all_companies' => '1',
    ], $over);
}

test('there is no public registration', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', payload())->assertNotFound();
    $this->assertDatabaseMissing('users', ['email' => 'new.agent@example.com']);
});

test('guest cannot create users', function () {
    $this->get(route('admin.users.create'))->assertRedirect(route('login'));
    $this->post(route('admin.users.store'), payload())->assertRedirect(route('login'));
    $this->assertDatabaseMissing('users', ['email' => 'new.agent@example.com']);
});

test('agent cannot create users', function () {
    $this->actingAs(User::factory()->agent()->create());

    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.users.create'))->assertForbidden();
    $this->post(route('admin.users.store'), payload())->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => 'new.agent@example.com']);
});

test('admin can create an agent who can then log in', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), payload())
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'new.agent@example.com',
        'role' => 'agent',
        'is_active' => 1,
        'all_companies' => 1,
        'created_by' => $admin->user_id,
    ]);

    auth()->logout();
    $this->post('/login', ['email' => 'new.agent@example.com', 'password' => 'secret-pass-1'])
        ->assertRedirect(route('agent.dashboard'));
});

test('role cannot be chosen through the request', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), payload(['role' => 'admin']));

    $this->assertDatabaseHas('users', ['email' => 'new.agent@example.com', 'role' => 'agent']);
});

test('password is stored hashed', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), payload());

    $stored = User::where('email', 'new.agent@example.com')->value('password_hash');
    $this->assertNotSame('secret-pass-1', $stored);
    expect(password_verify('secret-pass-1', $stored))->toBeTrue();
});

test('restricted agent gets selected companies', function () {
    $a = Company::create(['company_code' => 'T1', 'name' => 'T One']);
    $b = Company::create(['company_code' => 'T2', 'name' => 'T Two']);
    Company::create(['company_code' => 'T3', 'name' => 'T Three']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), payload([
            'all_companies' => '0',
            'companies' => [$a->company_id, $b->company_id],
        ]))
        ->assertRedirect(route('admin.users.index'));

    $agent = User::where('email', 'new.agent@example.com')->first();
    expect($agent->all_companies)->toBeFalse();
    expect($agent->companies()->pluck('companies.company_id')->all())->toEqualCanonicalizing([$a->company_id, $b->company_id]);
});

test('restricted agent needs at least one company', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), payload(['all_companies' => '0']))
        ->assertSessionHasErrors('companies');

    $this->assertDatabaseMissing('users', ['email' => 'new.agent@example.com']);
});

test('validation rejects duplicate email and weak password', function () {
    $existing = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), payload([
            'email' => $existing->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))
        ->assertSessionHasErrors(['email', 'password']);
});

test('admin sees the user list and form', function () {
    User::factory()->agent()->create(['full_name' => 'Listed Agent']);

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.users.index'))->assertOk()->assertSee('Listed Agent');
    $this->get(route('admin.users.create'))->assertOk()->assertSee('New agent');
});
