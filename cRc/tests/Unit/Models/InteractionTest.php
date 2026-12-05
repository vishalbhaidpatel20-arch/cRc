<?php

namespace Tests\Unit\Models\InteractionTest;

use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Carbon::setTestNow('2026-06-15 12:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

/** @return list<string> */
function enumValues(string $column): array
{
    $type = DB::selectOne(
        'SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [DB::getDatabaseName(), 'interactions', $column]
    )->t;
    preg_match_all("/'([^']*)'/", $type, $m);

    return $m[1];
}

function at(string $when): Interaction
{
    return new Interaction(['interaction_at' => $when]);
}

function ids(?string $term): array
{
    return Interaction::search($term)->pluck('interactions.interaction_id')->all();
}

test('topics match database enum', function () {
    expect(Interaction::TOPICS)->toBe(enumValues('topic'));
});

test('channels match database enum', function () {
    expect(Interaction::CHANNELS)->toBe(enumValues('channel'));
});

test('directions match database enum', function () {
    expect(Interaction::DIRECTIONS)->toBe(enumValues('direction'));
});

test('interaction at is cast to datetime', function () {
    $row = Interaction::factory()->create(['interaction_at' => '2026-06-10 08:05:00'])->fresh();

    expect($row->interaction_at)->toBeInstanceOf(Carbon::class);
    expect($row->interaction_at->format('Y-m-d H:i:s'))->toBe('2026-06-10 08:05:00');
});

test('when label today', function () {
    expect(at('2026-06-15 08:05:00')->whenLabel())->toBe('Today, 08:05');
});

test('when label yesterday', function () {
    expect(at('2026-06-14 23:59:00')->whenLabel())->toBe('Yesterday, 23:59');
});

test('when label same year', function () {
    expect(at('2026-01-18 10:00:00')->whenLabel())->toBe('18 Jan');
});

test('when label other year', function () {
    expect(at('2025-10-18 10:00:00')->whenLabel())->toBe('18 Oct 2025');
});

test('channel label names', function () {
    expect(Interaction::channelLabel('call'))->toBe('Call');
    expect(Interaction::channelLabel('email'))->toBe('Email');
    expect(Interaction::channelLabel('whatsapp'))->toBe('WhatsApp');
    expect(Interaction::channelLabel('meeting'))->toBe('Meeting');
});

test('search matches summary', function () {
    $hit = Interaction::factory()->create(['summary' => 'Asked about the quokka invoice']);
    Interaction::factory()->create(['summary' => 'Unrelated chat']);

    expect(ids('quokka'))->toBe([$hit->interaction_id]);
});

test('search matches contact name case insensitively', function () {
    $contact = Contact::factory()->create(['full_name' => 'Quentin Findme']);
    $hit = Interaction::factory()->create(['contact_id' => $contact->contact_id, 'summary' => 'Hello']);
    Interaction::factory()->create(['summary' => 'Hello']);

    expect(ids('qUENTIN'))->toBe([$hit->interaction_id]);
});

test('search trims term', function () {
    $hit = Interaction::factory()->create(['summary' => 'Asked about quokka']);
    Interaction::factory()->create(['summary' => 'Other']);

    expect(ids('  quokka  '))->toBe([$hit->interaction_id]);
});

test('search blank or null returns all', function () {
    Interaction::factory()->count(2)->create();

    expect(ids(''))->toHaveCount(2);
    expect(ids('   '))->toHaveCount(2);
    expect(ids(null))->toHaveCount(2);
});

test('search percent and underscore are literal', function () {
    $pct = Interaction::factory()->create(['summary' => 'Gave 100% discount']);
    Interaction::factory()->create(['summary' => 'Gave 100 discount']);
    $und = Interaction::factory()->create(['summary' => 'Code A_c used']);
    Interaction::factory()->create(['summary' => 'Code Abc used']);

    expect(ids('100%'))->toBe([$pct->interaction_id]);
    expect(ids('A_c'))->toBe([$und->interaction_id]);
});

test('contact and user relations', function () {
    $contact = Contact::factory()->create();
    $user = User::factory()->agent()->create();
    $row = Interaction::factory()->create(['contact_id' => $contact->contact_id, 'user_id' => $user->user_id]);

    expect($row->contact->is($contact))->toBeTrue();
    expect($row->user->is($user))->toBeTrue();
});

test('ticket relation is null without ticket', function () {
    expect(Interaction::factory()->create()->ticket)->toBeNull();
});

test('ticket relation returns ticket for admin', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->assignedTo($agent)->create();
    $row = Interaction::factory()->create(['ticket_id' => $ticket->ticket_id]);

    $this->actingAs($admin);

    expect($row->fresh()->ticket->is($ticket))->toBeTrue();
});

test('ticket relation is hidden by global scope for another agent', function () {
    $owner = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($owner)->create();
    $row = Interaction::factory()->create(['ticket_id' => $ticket->ticket_id]);

    $this->actingAs($other);

    expect($row->fresh()->ticket)->toBeNull();
});

test('ticket relation is visible to the assigned agent', function () {
    $owner = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($owner)->create();
    $row = Interaction::factory()->create(['ticket_id' => $ticket->ticket_id]);

    $this->actingAs($owner);

    expect($row->fresh()->ticket->is($ticket))->toBeTrue();
});
