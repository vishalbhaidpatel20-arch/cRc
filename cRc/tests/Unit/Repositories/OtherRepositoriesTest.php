<?php

use App\Models\CalendarEvent;
use App\Models\Company;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\User;
use App\Repositories\Contracts\CalendarEventRepository;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\MessageTemplateRepository;
use App\Repositories\EloquentCalendarEventRepository;
use App\Repositories\EloquentContactRepository;
use App\Repositories\EloquentMessageTemplateRepository;

test('the three interfaces are bound to their eloquent classes', function () {
    expect(app(ContactRepository::class))->toBeInstanceOf(EloquentContactRepository::class);
    expect(app(MessageTemplateRepository::class))->toBeInstanceOf(EloquentMessageTemplateRepository::class);
    expect(app(CalendarEventRepository::class))->toBeInstanceOf(EloquentCalendarEventRepository::class);
});

test('contact listing filters by company status and search', function () {
    $a = Company::factory()->create(['name' => 'A Co']);
    $b = Company::factory()->create(['name' => 'B Co']);
    Contact::factory()->create(['company_id' => $a->company_id, 'full_name' => 'Anna Zzqx', 'is_active' => true]);
    Contact::factory()->create(['company_id' => $b->company_id, 'full_name' => 'Boris', 'is_active' => true]);
    Contact::factory()->create(['company_id' => $b->company_id, 'full_name' => 'Cleo', 'is_active' => false]);
    $repo = app(ContactRepository::class);

    expect($repo->listing(null, null, 'active', 20)->pluck('full_name')->all())->toBe(['Anna Zzqx', 'Boris']);
    expect($repo->listing(null, null, 'inactive', 20)->pluck('full_name')->all())->toBe(['Cleo']);
    expect($repo->listing(null, $b->company_id, 'all', 20)->pluck('full_name')->all())->toBe(['Boris', 'Cleo']);
    expect($repo->listing('Zzqx', null, 'all', 20)->pluck('full_name')->all())->toBe(['Anna Zzqx']);
});

test('contact form lists active companies plus the current one', function () {
    Company::factory()->create(['name' => 'Live Co', 'is_active' => true]);
    $old = Company::factory()->create(['name' => 'Old Co', 'is_active' => false]);
    Company::factory()->create(['name' => 'Gone Co', 'is_active' => false]);
    $contact = new Contact(['company_id' => $old->company_id]);

    $names = app(ContactRepository::class)->formCompanies($contact)->pluck('name')->all();

    expect($names)->toBe(['Live Co', 'Old Co']);
});

test('creating a primary contact clears the other primary and saves modules and time', function () {
    $company = Company::factory()->create();
    $first = Contact::factory()->create(['company_id' => $company->company_id, 'is_primary' => true]);
    $module = ProductModule::create(['name' => 'Billing']);
    $repo = app(ContactRepository::class);

    $second = $repo->createWithExtras(
        Contact::factory()->make(['company_id' => $company->company_id, 'is_primary' => true])->getAttributes(),
        [$module->module_id],
        'Mornings',
    );

    expect((bool) $first->fresh()->is_primary)->toBeFalse();
    expect((bool) $second->fresh()->is_primary)->toBeTrue();
    expect($second->modules()->pluck('product_modules.module_id')->all())->toBe([$module->module_id]);
    expect($second->fresh()->profile->preferred_time)->toBe('Mornings');

    $repo->updateWithExtras($second, ['full_name' => 'Renamed'], [], null);

    expect($second->fresh()->full_name)->toBe('Renamed');
    expect($second->modules()->pluck('product_modules.module_id')->all())->toBe([]);
    expect($second->fresh()->profile->preferred_time)->toBeNull();
});

test('contact page of counts active contacts before the name', function () {
    foreach (['A', 'B', 'C', 'D'] as $n) {
        Contact::factory()->create(['full_name' => $n.' Person', 'is_active' => true]);
    }

    expect(app(ContactRepository::class)->pageOf('B Person', 2))->toBe(1);
    expect(app(ContactRepository::class)->pageOf('D Person', 2))->toBe(2);
});

test('template listing filters and orders and page of finds the row', function () {
    $bug = MessageTemplate::factory()->create(['name' => 'B one', 'category' => 'bug', 'channel' => 'email']);
    MessageTemplate::factory()->create(['name' => 'Q one', 'category' => 'query', 'channel' => 'email']);
    MessageTemplate::factory()->whatsapp()->create(['name' => 'Q two', 'category' => 'query']);
    MessageTemplate::factory()->inactive()->create(['name' => 'Off', 'category' => 'bug']);
    $repo = app(MessageTemplateRepository::class);

    expect($repo->listing(null, null, 'active', 20)->pluck('name')->all())->toBe(['Q one', 'Q two', 'B one']);
    expect($repo->listing('whatsapp', null, 'active', 20)->pluck('name')->all())->toBe(['Q two']);
    expect($repo->listing(null, 'bug', 'active', 20)->pluck('name')->all())->toBe(['B one']);
    expect($repo->listing(null, null, 'inactive', 20)->pluck('name')->all())->toBe(['Off']);
    expect($repo->pageOf(MessageTemplate::where('name', 'Q two')->first(), 2))->toBe(1);
    expect($repo->pageOf($bug, 2))->toBe(2);
    expect($repo->pageOf(MessageTemplate::where('name', 'Off')->first(), 2))->toBe(1);
    // not in the active list
});

test('calendar events are listed per owner and can be toggled and deleted', function () {
    $alice = User::factory()->agent()->create();
    $bob = User::factory()->agent()->create();
    $mine = CalendarEvent::create(['user_id' => $alice->user_id, 'title' => 'Mine', 'start_at' => '2026-12-10 09:00:00', 'status' => 'planned']);
    CalendarEvent::create(['user_id' => $alice->user_id, 'title' => 'Outside', 'start_at' => '2027-02-01 09:00:00', 'status' => 'planned']);
    CalendarEvent::create(['user_id' => $bob->user_id, 'title' => 'Bobs', 'start_at' => '2026-12-10 10:00:00', 'status' => 'planned']);
    $repo = app(CalendarEventRepository::class);

    expect($repo->forUserBetween($alice->user_id, '2026-12-01 00:00:00', '2026-12-31 23:59:59')->pluck('title')->all())->toBe(['Mine']);

    $repo->toggleDone($mine);
    expect($mine->fresh()->status)->toBe('done');
    $repo->toggleDone($mine);
    expect($mine->fresh()->status)->toBe('planned');

    $repo->delete($mine);
    expect($mine->fresh())->toBeNull();
});
