<?php

/** The HasActiveFlag trait: one block of code shared by four models. */

use App\Models\Company;
use App\Models\Concerns\HasActiveFlag;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\User;

test('the four models with is_active use the trait', function (string $model) {
    expect(class_uses_recursive($model))->toContain(HasActiveFlag::class);
})->with([Company::class, Contact::class, MessageTemplate::class, User::class]);

test('active and inactive scopes filter rows', function () {
    $on = Company::factory()->create(['name' => 'On Co', 'is_active' => true]);
    $off = Company::factory()->create(['name' => 'Off Co', 'is_active' => false]);

    expect(Company::active()->pluck('company_id')->all())->toBe([$on->company_id])
        ->and(Company::inactive()->pluck('company_id')->all())->toBe([$off->company_id])
        ->and(Company::count())->toBe(2);   // without a scope, both
});

test('the same scope works on another model and after other conditions', function () {
    User::factory()->agent()->create(['is_active' => true]);
    User::factory()->agent()->create(['is_active' => false]);
    User::factory()->admin()->create(['is_active' => true]);

    expect(User::where('role', User::ROLE_AGENT)->active()->count())->toBe(1)
        ->and(User::active()->count())->toBe(2);
});

test('the scope names the table so it works in a join', function () {
    $sql = Contact::query()->join('companies', 'companies.company_id', '=', 'contacts.company_id')->active()->toSql();

    expect($sql)->toContain('`contacts`.`is_active`');   // not an ambiguous "is_active"
});

test('isActive and toggleActive', function () {
    $template = MessageTemplate::factory()->create(['is_active' => true]);
    expect($template->isActive())->toBeTrue();

    expect($template->toggleActive())->toBeFalse();   // returns the new state
    expect($template->fresh()->isActive())->toBeFalse();   // and it was saved

    expect($template->toggleActive())->toBeTrue();
    expect($template)->toBeActiveRecord();
});
