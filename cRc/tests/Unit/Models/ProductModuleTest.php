<?php

use App\Models\Contact;
use App\Models\ProductModule;

test('table key and timestamps configuration', function () {
    $model = new ProductModule;

    expect($model->getTable())->toBe('product_modules');
    expect($model->getKeyName())->toBe('module_id');
    expect($model->getIncrementing())->toBeTrue();
    expect($model->usesTimestamps())->toBeFalse();
});

test('fillable attributes', function () {
    expect((new ProductModule)->getFillable())->toBe(['name', 'description']);
});

test('module id is not mass assignable', function () {
    $module = new ProductModule(['module_id' => 999, 'name' => 'Billing']);

    expect($module->module_id)->toBeNull();
    expect($module->name)->toBe('Billing');
});

test('description is optional', function () {
    $module = ProductModule::create(['name' => 'Billing'])->fresh();

    expect($module->description)->toBeNull();
});

test('contacts relation returns attached contacts', function () {
    $module = ProductModule::create(['name' => 'Billing']);
    $a = Contact::factory()->create();
    $b = Contact::factory()->create();
    Contact::factory()->create();
    $module->contacts()->attach([$a->contact_id, $b->contact_id]);

    expect($module->contacts->pluck('contact_id')->all())->toEqualCanonicalizing([$a->contact_id, $b->contact_id]);
});
