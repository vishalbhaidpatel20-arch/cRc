<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('user default is an active agent with all companies', function () {
    $user = User::factory()->create()->fresh();

    expect($user->role)->toBe('agent');
    expect($user->is_active)->toBeTrue();
    expect($user->all_companies)->toBeTrue();
});

test('user admin state', function () {
    expect(User::factory()->admin()->create()->role)->toBe('admin');
});

test('user agent state', function () {
    expect(User::factory()->admin()->agent()->create()->role)->toBe('agent');
});

test('user inactive state', function () {
    expect(User::factory()->inactive()->create()->fresh()->is_active)->toBeFalse();
});

test('user invited state has no password', function () {
    expect(User::factory()->invited()->create()->fresh()->password_hash)->toBeNull();
});

test('user default password is password', function () {
    $user = User::factory()->create();

    expect(Hash::check('password', $user->password_hash))->toBeTrue();
    expect(Hash::check('wrong', $user->password_hash))->toBeFalse();
});

test('user emails are unique across many creates', function () {
    User::factory()->count(30)->create();

    expect(User::query()->distinct()->count('email'))->toBe(30);
});

test('company default is active and inactive state', function () {
    expect(Company::factory()->create()->fresh()->is_active)->toBeTrue();
    expect(Company::factory()->inactive()->create()->fresh()->is_active)->toBeFalse();
});

test('company codes and names are unique', function () {
    Company::factory()->count(20)->create();

    expect(Company::query()->distinct()->count('company_code'))->toBe(20);
    expect(Company::query()->distinct()->count('name'))->toBe(20);
});

test('contact factory creates a company', function () {
    $contact = Contact::factory()->create();

    expect($contact->company)->not->toBeNull();
    $this->assertDatabaseCount('companies', 1);
});

test('contact defaults and inactive state', function () {
    expect(Contact::factory()->create()->fresh()->is_active)->toBeTrue();
    expect(Contact::factory()->inactive()->create()->fresh()->is_active)->toBeFalse();
});

test('contact emails are unique across many creates', function () {
    Contact::factory()->count(20)->create();

    expect(Contact::query()->distinct()->count('email'))->toBe(20);
});
