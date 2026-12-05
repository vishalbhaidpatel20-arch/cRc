<?php

use App\Models\Contact;
use App\Models\ContactProfile;
use Illuminate\Support\Carbon;

test('table key and timestamps configuration', function () {
    $model = new ContactProfile;

    expect($model->getTable())->toBe('contact_profiles');
    expect($model->getKeyName())->toBe('contact_id');
    expect($model->getIncrementing())->toBeFalse();
    expect($model->usesTimestamps())->toBeFalse();
});

test('fillable attributes', function () {
    expect((new ContactProfile)->getFillable())->toBe(['contact_id', 'alt_phone', 'birthday', 'language', 'preferred_time', 'notes']);
});

test('contact id is kept as the primary key when created', function () {
    $contact = Contact::factory()->create();
    $profile = ContactProfile::create(['contact_id' => $contact->contact_id, 'language' => 'Gujarati']);

    expect($profile->getKey())->toBe($contact->contact_id);
    expect(ContactProfile::find($contact->contact_id)->language)->toBe('Gujarati');
});

test('birthday is cast to date', function () {
    $contact = Contact::factory()->create();
    ContactProfile::create(['contact_id' => $contact->contact_id, 'birthday' => '1990-04-17']);

    $profile = ContactProfile::find($contact->contact_id);

    expect($profile->birthday)->toBeInstanceOf(Carbon::class);
    expect($profile->birthday->format('Y-m-d'))->toBe('1990-04-17');
});

test('optional fields default to null', function () {
    $contact = Contact::factory()->create();
    ContactProfile::create(['contact_id' => $contact->contact_id]);

    $profile = ContactProfile::find($contact->contact_id);

    expect($profile->alt_phone)->toBeNull();
    expect($profile->birthday)->toBeNull();
    expect($profile->language)->toBeNull();
    expect($profile->preferred_time)->toBeNull();
    expect($profile->notes)->toBeNull();
});

test('contact relation returns owner', function () {
    $contact = Contact::factory()->create();
    $profile = ContactProfile::create(['contact_id' => $contact->contact_id]);

    expect($profile->contact->is($contact))->toBeTrue();
});

test('contact profile relation returns profile', function () {
    $contact = Contact::factory()->create();
    ContactProfile::create(['contact_id' => $contact->contact_id, 'notes' => 'Prefers mornings']);

    expect($contact->profile->notes)->toBe('Prefers mornings');
});

test('contact without profile returns null', function () {
    expect(Contact::factory()->create()->profile)->toBeNull();
});
