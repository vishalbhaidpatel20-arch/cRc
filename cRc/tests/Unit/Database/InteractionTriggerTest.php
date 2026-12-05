<?php

namespace Tests\Unit\Database\InteractionTriggerTest;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function log(Contact $contact, User $user, string $at): void
{
    DB::table('interactions')->insert([
        'contact_id' => $contact->contact_id,
        'user_id' => $user->user_id,
        'channel' => 'call',
        'direction' => 'outbound',
        'summary' => 'Trigger test',
        'interaction_at' => $at,
    ]);
}

function last(Contact $contact): ?string
{
    return DB::table('contacts')->where('contact_id', $contact->contact_id)->value('last_contacted_at');
}

test('first interaction sets last contacted at', function () {
    $contact = Contact::factory()->create();
    $user = User::factory()->create();
    expect(last($contact))->toBeNull();

    log($contact, $user, '2026-03-01 10:00:00');

    expect(last($contact))->toBe('2026-03-01 10:00:00');
});

test('later interaction moves it forward', function () {
    $contact = Contact::factory()->create();
    $user = User::factory()->create();
    log($contact, $user, '2026-03-01 10:00:00');

    log($contact, $user, '2026-03-05 09:30:00');

    expect(last($contact))->toBe('2026-03-05 09:30:00');
});

test('back dated interaction does not move it backwards', function () {
    $contact = Contact::factory()->create();
    $user = User::factory()->create();
    log($contact, $user, '2026-03-05 09:30:00');

    log($contact, $user, '2026-02-01 08:00:00');

    expect(last($contact))->toBe('2026-03-05 09:30:00');
});

test('other contacts are unaffected', function () {
    $contact = Contact::factory()->create();
    $other = Contact::factory()->create();
    $user = User::factory()->create();

    log($contact, $user, '2026-03-01 10:00:00');

    expect(last($other))->toBeNull();
});
