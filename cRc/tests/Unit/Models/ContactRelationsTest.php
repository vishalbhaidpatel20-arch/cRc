<?php

namespace Tests\Unit\Models\ContactRelationsTest;

use App\Models\Contact;
use App\Models\ProductModule;

function initialsOf(string $name): string
{
    return (new Contact(['full_name' => $name]))->initials();
}

test('modules relation returns attached modules', function () {
    $contact = Contact::factory()->create();
    $m = ProductModule::create(['name' => 'Billing']);
    $contact->modules()->attach($m->module_id);

    expect($contact->modules->pluck('module_id')->all())->toBe([$m->module_id]);
});

test('modules are ordered by name', function () {
    $contact = Contact::factory()->create();
    $z = ProductModule::create(['name' => 'Reports']);
    $a = ProductModule::create(['name' => 'Billing']);
    $m = ProductModule::create(['name' => 'Invoicing']);
    $contact->modules()->attach([$z->module_id, $a->module_id, $m->module_id]);

    expect($contact->modules->pluck('name')->all())->toBe(['Billing', 'Invoicing', 'Reports']);
});

test('modules are empty by default and per contact', function () {
    $withModule = Contact::factory()->create();
    $without = Contact::factory()->create();
    $withModule->modules()->attach(ProductModule::create(['name' => 'Billing'])->module_id);

    expect($without->modules)->toHaveCount(0);
    expect($withModule->modules)->toHaveCount(1);
});

test('initials two names', function () {
    expect(initialsOf('Rohan Shah'))->toBe('RS');
});

test('initials single name', function () {
    expect(initialsOf('Rohan'))->toBe('R');
});

test('initials uses only first two words', function () {
    expect(initialsOf('Anna Beth Carter'))->toBe('AB');
});

test('initials ignores extra spaces', function () {
    expect(initialsOf("   rohan   \t  shah  "))->toBe('RS');
});

test('initials are uppercased', function () {
    expect(initialsOf('rohan shah'))->toBe('RS');
});

test('initials handle unicode', function () {
    expect(initialsOf('Ünal Çelik'))->toBe('ÜÇ');
});

test('initials lowercase unicode is uppercased', function () {
    expect(initialsOf('ünal çelik'))->toBe('ÜÇ');
});

test('initials empty string gives question mark', function () {
    expect(initialsOf(''))->toBe('?');
});

test('initials whitespace only gives question mark', function () {
    expect(initialsOf('    '))->toBe('?');
});

test('initials very long name still two letters', function () {
    expect(initialsOf(str_repeat('A', 5000).' '.str_repeat('B', 5000)))->toBe('AB');
});
