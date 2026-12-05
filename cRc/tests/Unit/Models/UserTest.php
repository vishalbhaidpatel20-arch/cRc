<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

test('role constants', function () {
    expect(User::ROLE_ADMIN)->toBe('admin');
    expect(User::ROLE_AGENT)->toBe('agent');
});

test('admin role helpers', function () {
    $user = User::factory()->admin()->make();

    expect($user->isAdmin())->toBeTrue();
    expect($user->isAgent())->toBeFalse();
});

test('agent role helpers', function () {
    $user = User::factory()->agent()->make();

    expect($user->isAgent())->toBeTrue();
    expect($user->isAdmin())->toBeFalse();
});

test('admin home route', function () {
    expect(User::factory()->admin()->make()->homeRoute())->toBe('admin.dashboard');
});

test('agent home route', function () {
    expect(User::factory()->agent()->make()->homeRoute())->toBe('agent.dashboard');
});

test('auth password is the stored hash', function () {
    $user = User::factory()->create();

    expect($user->getAuthPassword())->not->toBeEmpty();
    expect($user->getAuthPassword())->toBe($user->password_hash);
    expect(Hash::check('password', $user->getAuthPassword()))->toBeTrue();
});

test('auth password is null for invited user', function () {
    $user = User::factory()->invited()->create();

    expect($user->fresh()->getAuthPassword())->toBeNull();
});

test('remember token name is empty', function () {
    expect((new User)->getRememberTokenName())->toBe('');
});

test('password is hashed on assignment', function () {
    $user = new User;
    $user->password_hash = 'plain-secret';

    $this->assertNotSame('plain-secret', $user->password_hash);
    expect(Hash::check('plain-secret', $user->password_hash))->toBeTrue();
});

test('password is not stored in plain text', function () {
    $user = User::factory()->create(['password_hash' => 'plain-secret']);

    $stored = User::query()->whereKey($user->user_id)->value('password_hash');

    $this->assertNotSame('plain-secret', $stored);
    expect(Hash::check('plain-secret', $stored))->toBeTrue();
});

test('password hash is hidden from array and json', function () {
    $user = User::factory()->create();

    $this->assertArrayNotHasKey('password_hash', $user->toArray());
    $this->assertStringNotContainsString('password_hash', $user->toJson());
});

test('flags are cast to booleans', function () {
    $user = User::factory()->create(['all_companies' => 0, 'is_active' => 1])->fresh();

    expect($user->all_companies)->toBeFalse();
    expect($user->is_active)->toBeTrue();
});

test('created at is cast to carbon', function () {
    $user = User::factory()->create()->fresh();

    expect($user->created_at)->toBeInstanceOf(Carbon::class);
});

test('user id is not mass assignable', function () {
    $user = new User;
    $user->fill(['user_id' => 999, 'full_name' => 'Fill Test']);

    expect($user->user_id)->toBeNull();
    expect($user->full_name)->toBe('Fill Test');
});

test('companies relation attaches and reads through pivot', function () {
    $user = User::factory()->create(['all_companies' => false]);
    $a = Company::factory()->create();
    $b = Company::factory()->create();
    Company::factory()->create();

    $user->companies()->attach([$a->company_id, $b->company_id]);

    expect($user->companies()->pluck('companies.company_id')->all())->toEqualCanonicalizing([$a->company_id, $b->company_id]);
    $this->assertDatabaseCount('user_companies', 2);
});

test('companies relation uses user companies table', function () {
    expect((new User)->companies()->getTable())->toBe('user_companies');
});
