<?php

namespace Tests\Unit\Models\ContactTest;

use App\Models\Company;
use App\Models\Contact;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function contact(array $attrs = []): Contact
{
    return Contact::factory()->create(array_merge([
        'full_name' => 'Plain Person',
        'email' => 'plain@example.com',
        'phone' => '1111111111',
        'whatsapp_no' => '2222222222',
        'position' => 'Clerk',
        'business_name' => 'Plain Biz',
    ], $attrs));
}

function decoy(): Contact
{
    return contact(['email' => 'decoy@example.com', 'full_name' => 'Decoy Person']);
}

function ids(?string $term): array
{
    return Contact::search($term)->pluck('contacts.contact_id')->all();
}

/** @return list<string> */
function enumValues(string $column): array
{
    $type = DB::selectOne(
        'SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [DB::getDatabaseName(), 'contacts', $column]
    )->t;
    preg_match_all("/'([^']*)'/", $type, $m);

    return $m[1];
}

test('search matches full name', function () {
    $hit = contact(['full_name' => 'Quentin Findme']);
    decoy();

    expect(ids('Quentin'))->toBe([$hit->contact_id]);
});

test('search matches email', function () {
    $hit = contact(['email' => 'q@findme.example']);
    decoy();

    expect(ids('findme.example'))->toBe([$hit->contact_id]);
});

test('search matches phone', function () {
    $hit = contact(['phone' => '9876501234']);
    decoy();

    expect(ids('98765012'))->toBe([$hit->contact_id]);
});

test('search matches whatsapp number', function () {
    $hit = contact(['whatsapp_no' => '9555500000']);
    decoy();

    expect(ids('95555000'))->toBe([$hit->contact_id]);
});

test('search matches position', function () {
    $hit = contact(['position' => 'Chief Wizard']);
    decoy();

    expect(ids('Wizard'))->toBe([$hit->contact_id]);
});

test('search matches business name', function () {
    $hit = contact(['business_name' => 'Gadget Emporium']);
    decoy();

    expect(ids('Emporium'))->toBe([$hit->contact_id]);
});

test('search matches company name', function () {
    $company = Company::factory()->create(['name' => 'Zebra Traders']);
    $hit = contact(['company_id' => $company->company_id]);
    decoy();

    expect(ids('Zebra'))->toBe([$hit->contact_id]);
});

test('search is case insensitive and trimmed', function () {
    $hit = contact(['full_name' => 'Quentin Findme']);

    expect(ids('  qUENTIN '))->toBe([$hit->contact_id]);
});

test('blank and null terms return everything', function () {
    contact();
    decoy();

    expect(ids(''))->toHaveCount(2);
    expect(ids('  '))->toHaveCount(2);
    expect(ids(null))->toHaveCount(2);
});

test('percent is treated literally', function () {
    contact();
    $hit = contact(['email' => 'o@example.com', 'position' => '100% Owner']);

    expect(ids('%'))->toBe([$hit->contact_id]);
});

test('underscore is treated literally', function () {
    contact(['full_name' => 'Abc Person']);
    $hit = contact(['email' => 'o@example.com', 'full_name' => 'A_c Person']);

    expect(ids('A_c'))->toBe([$hit->contact_id]);
});

test('company relation', function () {
    $company = Company::factory()->create();
    $contact = contact(['company_id' => $company->company_id]);

    expect($contact->company->is($company))->toBeTrue();
});

test('product roles match database enum', function () {
    expect(Contact::PRODUCT_ROLES)->toBe(enumValues('product_role'));
});

test('channels match database enum', function () {
    expect(Contact::CHANNELS)->toBe(enumValues('preferred_channel'));
});

test('flags are cast to booleans', function () {
    $contact = contact(['is_primary' => 1, 'is_active' => 0])->fresh();

    expect($contact->is_primary)->toBeTrue();
    expect($contact->is_active)->toBeFalse();
});

test('last contacted at is carbon or null', function () {
    $contact = contact();
    expect($contact->fresh()->last_contacted_at)->toBeNull();

    $contact->forceFill(['last_contacted_at' => '2026-01-02 03:04:05'])->save();

    expect($contact->fresh()->last_contacted_at)->toBeInstanceOf(Carbon::class);
    expect($contact->fresh()->last_contacted_at->format('Y-m-d H:i:s'))->toBe('2026-01-02 03:04:05');
});

test('created at is cast to carbon', function () {
    expect(contact()->fresh()->created_at)->toBeInstanceOf(Carbon::class);
});
