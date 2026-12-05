<?php

namespace Tests\Unit\Database\SchemaGuardTest;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function deleteRule(string $table, string $column): ?string
{
    $row = DB::selectOne(
        'SELECT rc.DELETE_RULE AS r
               FROM information_schema.KEY_COLUMN_USAGE k
               JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
                 ON rc.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND rc.CONSTRAINT_NAME = k.CONSTRAINT_NAME
              WHERE k.TABLE_SCHEMA = ? AND k.TABLE_NAME = ? AND k.COLUMN_NAME = ?
                AND k.REFERENCED_TABLE_NAME IS NOT NULL',
        [DB::getDatabaseName(), $table, $column]
    );

    return $row?->r;
}

function isUnique(string $table, string $column): bool
{
    return DB::selectOne(
        'SELECT COUNT(*) AS c FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND NON_UNIQUE = 0 AND SEQ_IN_INDEX = 1',
        [DB::getDatabaseName(), $table, $column]
    )->c > 0;
}

test('contacts company is restrict', function () {
    expect(deleteRule('contacts', 'company_id'))->toBe('RESTRICT');
});

test('tickets company is restrict', function () {
    expect(deleteRule('tickets', 'company_id'))->toBe('RESTRICT');
});

test('tickets contact is restrict', function () {
    expect(deleteRule('tickets', 'contact_id'))->toBe('RESTRICT');
});

test('tickets assigned to is set null', function () {
    expect(deleteRule('tickets', 'assigned_to'))->toBe('SET NULL');
});

test('contact profiles contact is cascade', function () {
    expect(deleteRule('contact_profiles', 'contact_id'))->toBe('CASCADE');
});

test('contact modules contact is cascade', function () {
    expect(deleteRule('contact_modules', 'contact_id'))->toBe('CASCADE');
});

test('user companies are cascade', function () {
    expect(deleteRule('user_companies', 'user_id'))->toBe('CASCADE');
    expect(deleteRule('user_companies', 'company_id'))->toBe('CASCADE');
});

test('ticket comments ticket is cascade', function () {
    expect(deleteRule('ticket_comments', 'ticket_id'))->toBe('CASCADE');
});

test('unique indexes exist', function () {
    expect(isUnique('users', 'email'))->toBeTrue();
    expect(isUnique('contacts', 'email'))->toBeTrue();
    expect(isUnique('companies', 'name'))->toBeTrue();
    expect(isUnique('companies', 'company_code'))->toBeTrue();
});

test('duplicate user email is rejected by the database', function () {
    User::factory()->create(['email' => 'dup@example.com']);

    $this->expectException(QueryException::class);
    User::factory()->create(['email' => 'dup@example.com']);
});

test('deleting a company with contacts is blocked', function () {
    $contact = Contact::factory()->create();

    $this->expectException(QueryException::class);
    $contact->company->delete();
});

test('ticket comment without author is rejected by check constraint', function () {
    $contact = Contact::factory()->create();
    DB::table('tickets')->insert([
        'ticket_no' => 'TKT-0001',
        'company_id' => $contact->company_id,
        'contact_id' => $contact->contact_id,
        'title' => 'Check test',
    ]);
    $ticketId = DB::table('tickets')->value('ticket_id');

    $this->expectException(QueryException::class);
    DB::table('ticket_comments')->insert(['ticket_id' => $ticketId, 'message' => 'orphan']);
});

test('ticket comment with an author is accepted', function () {
    $contact = Contact::factory()->create();
    DB::table('tickets')->insert([
        'ticket_no' => 'TKT-0001',
        'company_id' => $contact->company_id,
        'contact_id' => $contact->contact_id,
        'title' => 'Check test',
    ]);
    $ticketId = DB::table('tickets')->value('ticket_id');

    DB::table('ticket_comments')->insert([
        'ticket_id' => $ticketId, 'contact_id' => $contact->contact_id, 'message' => 'hello',
    ]);

    $this->assertDatabaseCount('ticket_comments', 1);
});
