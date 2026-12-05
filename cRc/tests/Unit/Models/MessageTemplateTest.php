<?php

namespace Tests\Unit\Models\MessageTemplateTest;

use App\Models\MessageTemplate;
use Illuminate\Support\Facades\DB;

/** @return list<string> */
function enumValues(string $column): array
{
    $type = DB::selectOne(
        'SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [DB::getDatabaseName(), 'message_templates', $column]
    )->t;
    preg_match_all("/'([^']*)'/", $type, $m);

    return $m[1];
}

test('categories match database enum', function () {
    expect(MessageTemplate::CATEGORIES)->toBe(enumValues('category'));
});

test('channels match database enum', function () {
    expect(MessageTemplate::CHANNELS)->toBe(enumValues('channel'));
});

test('placeholder keys', function () {
    expect(array_keys(MessageTemplate::PLACEHOLDERS))->toBe(['name', 'company', 'ticket_no', 'ticket_title', 'agent_name']);
});

test('every placeholder has a description', function () {
    foreach (MessageTemplate::PLACEHOLDERS as $key => $description) {
        $this->assertNotSame('', trim($description), "placeholder $key");
    }
});

test('token wraps key in double braces', function () {
    expect(MessageTemplate::token('name'))->toBe('{{name}}');
    expect(MessageTemplate::token('ticket_no'))->toBe('{{ticket_no}}');
});

test('token of every placeholder is well formed', function () {
    foreach (array_keys(MessageTemplate::PLACEHOLDERS) as $key) {
        expect(MessageTemplate::token($key))->toBe('{{'.$key.'}}');
    }
});

test('is active is cast to boolean', function () {
    $active = MessageTemplate::factory()->create()->fresh();
    $inactive = MessageTemplate::factory()->inactive()->create()->fresh();

    expect($active->is_active)->toBeTrue();
    expect($inactive->is_active)->toBeFalse();
});

test('table key and timestamps configuration', function () {
    $model = new MessageTemplate;

    expect($model->getTable())->toBe('message_templates');
    expect($model->getKeyName())->toBe('template_id');
    expect($model->usesTimestamps())->toBeFalse();
});

test('fillable attributes', function () {
    expect((new MessageTemplate)->getFillable())->toBe(['name', 'category', 'channel', 'subject', 'body', 'is_active']);
});

test('whatsapp template has no subject', function () {
    expect(MessageTemplate::factory()->whatsapp()->create()->fresh()->subject)->toBeNull();
});
