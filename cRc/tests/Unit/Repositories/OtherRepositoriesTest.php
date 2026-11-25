<?php

namespace Tests\Unit\Repositories;

use App\Models\CalendarEvent;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\User;
use App\Repositories\Contracts\CalendarEventRepository;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\FollowUpRepository;
use App\Repositories\Contracts\MessageTemplateRepository;
use App\Repositories\EloquentCalendarEventRepository;
use App\Repositories\EloquentContactRepository;
use App\Repositories\EloquentFollowUpRepository;
use App\Repositories\EloquentMessageTemplateRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Repository layer, phase 2: Contact, MessageTemplate, FollowUp and CalendarEvent. */
class OtherRepositoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_interfaces_are_bound_to_their_eloquent_classes(): void
    {
        $this->assertInstanceOf(EloquentContactRepository::class, app(ContactRepository::class));
        $this->assertInstanceOf(EloquentMessageTemplateRepository::class, app(MessageTemplateRepository::class));
        $this->assertInstanceOf(EloquentFollowUpRepository::class, app(FollowUpRepository::class));
        $this->assertInstanceOf(EloquentCalendarEventRepository::class, app(CalendarEventRepository::class));
    }

    // ---- contacts

    public function test_contact_listing_filters_by_company_status_and_search(): void
    {
        $a = Company::factory()->create(['name' => 'A Co']);
        $b = Company::factory()->create(['name' => 'B Co']);
        Contact::factory()->create(['company_id' => $a->company_id, 'full_name' => 'Anna Zzqx', 'is_active' => true]);
        Contact::factory()->create(['company_id' => $b->company_id, 'full_name' => 'Boris', 'is_active' => true]);
        Contact::factory()->create(['company_id' => $b->company_id, 'full_name' => 'Cleo', 'is_active' => false]);
        $repo = app(ContactRepository::class);

        $this->assertSame(['Anna Zzqx', 'Boris'], $repo->listing(null, null, 'active', 20)->pluck('full_name')->all());
        $this->assertSame(['Cleo'], $repo->listing(null, null, 'inactive', 20)->pluck('full_name')->all());
        $this->assertSame(['Boris', 'Cleo'], $repo->listing(null, $b->company_id, 'all', 20)->pluck('full_name')->all());
        $this->assertSame(['Anna Zzqx'], $repo->listing('Zzqx', null, 'all', 20)->pluck('full_name')->all());
    }

    public function test_contact_form_lists_active_companies_plus_the_current_one(): void
    {
        Company::factory()->create(['name' => 'Live Co', 'is_active' => true]);
        $old = Company::factory()->create(['name' => 'Old Co', 'is_active' => false]);
        Company::factory()->create(['name' => 'Gone Co', 'is_active' => false]);
        $contact = new Contact(['company_id' => $old->company_id]);

        $names = app(ContactRepository::class)->formCompanies($contact)->pluck('name')->all();

        $this->assertSame(['Live Co', 'Old Co'], $names);
    }

    public function test_creating_a_primary_contact_clears_the_other_primary_and_saves_modules_and_time(): void
    {
        $company = Company::factory()->create();
        $first = Contact::factory()->create(['company_id' => $company->company_id, 'is_primary' => true]);
        $module = ProductModule::create(['name' => 'Billing']);
        $repo = app(ContactRepository::class);

        $second = $repo->createWithExtras(
            Contact::factory()->make(['company_id' => $company->company_id, 'is_primary' => true])->getAttributes(),
            [$module->module_id],
            'Mornings',
        );

        $this->assertFalse((bool) $first->fresh()->is_primary);
        $this->assertTrue((bool) $second->fresh()->is_primary);
        $this->assertSame([$module->module_id], $second->modules()->pluck('product_modules.module_id')->all());
        $this->assertSame('Mornings', $second->fresh()->profile->preferred_time);

        $repo->updateWithExtras($second, ['full_name' => 'Renamed'], [], null);

        $this->assertSame('Renamed', $second->fresh()->full_name);
        $this->assertSame([], $second->modules()->pluck('product_modules.module_id')->all());
        $this->assertNull($second->fresh()->profile->preferred_time);
    }

    public function test_contact_page_of_counts_active_contacts_before_the_name(): void
    {
        foreach (['A', 'B', 'C', 'D'] as $n) {
            Contact::factory()->create(['full_name' => $n.' Person', 'is_active' => true]);
        }

        $this->assertSame(1, app(ContactRepository::class)->pageOf('B Person', 2));
        $this->assertSame(2, app(ContactRepository::class)->pageOf('D Person', 2));
    }

    // ---- message templates

    public function test_template_listing_filters_and_orders_and_page_of_finds_the_row(): void
    {
        $bug = MessageTemplate::factory()->create(['name' => 'B one', 'category' => 'bug', 'channel' => 'email']);
        MessageTemplate::factory()->create(['name' => 'Q one', 'category' => 'query', 'channel' => 'email']);
        MessageTemplate::factory()->whatsapp()->create(['name' => 'Q two', 'category' => 'query']);
        MessageTemplate::factory()->inactive()->create(['name' => 'Off', 'category' => 'bug']);
        $repo = app(MessageTemplateRepository::class);

        $this->assertSame(['Q one', 'Q two', 'B one'], $repo->listing(null, null, 'active', 20)->pluck('name')->all());
        $this->assertSame(['Q two'], $repo->listing('whatsapp', null, 'active', 20)->pluck('name')->all());
        $this->assertSame(['B one'], $repo->listing(null, 'bug', 'active', 20)->pluck('name')->all());
        $this->assertSame(['Off'], $repo->listing(null, null, 'inactive', 20)->pluck('name')->all());
        $this->assertSame(1, $repo->pageOf(MessageTemplate::where('name', 'Q two')->first(), 2));
        $this->assertSame(2, $repo->pageOf($bug, 2));
        $this->assertSame(1, $repo->pageOf(MessageTemplate::where('name', 'Off')->first(), 2));   // not in the active list
    }

    // ---- follow-ups

    private function followUp(User $agent, string $text, int $days, string $status = 'pending'): FollowUp
    {
        return FollowUp::create([
            'contact_id' => Contact::factory()->create()->contact_id,
            'assigned_to' => $agent->user_id,
            'due_date' => today()->addDays($days)->format('Y-m-d'),
            'description' => $text,
            'status' => $status,
            'completed_at' => $status === 'done' ? now() : null,
        ]);
    }

    public function test_follow_up_listing_filters_by_agent_filter_and_term(): void
    {
        $alice = User::factory()->agent()->create();
        $bob = User::factory()->agent()->create();
        $this->followUp($alice, 'late call', -2);
        $this->followUp($alice, 'today call', 0);
        $this->followUp($alice, 'future call', 3);
        $this->followUp($alice, 'finished call', -1, 'done');
        $this->followUp($bob, 'bobs call', -1);
        $repo = app(FollowUpRepository::class);
        $texts = fn ($p) => $p->pluck('description')->sort()->values()->all();

        $this->assertSame(['future call', 'late call', 'today call'], $texts($repo->listing('pending', '', $alice->user_id, 20)));
        $this->assertSame(['late call'], $texts($repo->listing('overdue', '', $alice->user_id, 20)));
        $this->assertSame(['late call', 'today call'], $texts($repo->listing('due', '', $alice->user_id, 20)));
        $this->assertSame(['today call'], $texts($repo->listing('today', '', $alice->user_id, 20)));
        $this->assertSame(['future call'], $texts($repo->listing('upcoming', '', $alice->user_id, 20)));
        $this->assertSame(['finished call'], $texts($repo->listing('done', '', $alice->user_id, 20)));
        $this->assertCount(5, $repo->listing('all', '', null, 20));          // null = everyone's
        $this->assertSame(['bobs call'], $texts($repo->listing('all', 'bobs', null, 20)));
    }

    public function test_follow_up_calendar_helpers_and_mark_done(): void
    {
        $alice = User::factory()->agent()->create();
        $bob = User::factory()->agent()->create();
        $late = $this->followUp($alice, 'late', -2);
        $this->followUp($alice, 'later', 10);
        $this->followUp($bob, 'not mine', -1);
        $repo = app(FollowUpRepository::class);

        $this->assertSame(['late'], $repo->pendingBetween($alice->user_id, today()->subDays(5)->format('Y-m-d'), today()->format('Y-m-d'))->pluck('description')->all());
        $this->assertSame(1, $repo->dueCount($alice->user_id, today()->format('Y-m-d')));
        $this->assertSame(2, $repo->overdueCount());   // everyone's: Alice's late one and Bob's
        $this->assertSame(['late'], $repo->dueForAgent($alice->user_id)->pluck('description')->all());
        $this->assertSame(['not mine'], $repo->dueForAgent($bob->user_id)->pluck('description')->all());

        $repo->markDone($late);

        $this->assertSame('done', $late->fresh()->status);
        $this->assertNotNull($late->fresh()->completed_at);
        $this->assertSame(0, $repo->dueCount($alice->user_id, today()->format('Y-m-d')));
    }

    // ---- calendar events

    public function test_calendar_events_are_listed_per_owner_and_can_be_toggled_and_deleted(): void
    {
        $alice = User::factory()->agent()->create();
        $bob = User::factory()->agent()->create();
        $mine = CalendarEvent::create(['user_id' => $alice->user_id, 'title' => 'Mine', 'start_at' => '2026-12-10 09:00:00', 'status' => 'planned']);
        CalendarEvent::create(['user_id' => $alice->user_id, 'title' => 'Outside', 'start_at' => '2027-02-01 09:00:00', 'status' => 'planned']);
        CalendarEvent::create(['user_id' => $bob->user_id, 'title' => 'Bobs', 'start_at' => '2026-12-10 10:00:00', 'status' => 'planned']);
        $repo = app(CalendarEventRepository::class);

        $this->assertSame(['Mine'], $repo->forUserBetween($alice->user_id, '2026-12-01 00:00:00', '2026-12-31 23:59:59')->pluck('title')->all());

        $repo->toggleDone($mine);
        $this->assertSame('done', $mine->fresh()->status);
        $repo->toggleDone($mine);
        $this->assertSame('planned', $mine->fresh()->status);

        $repo->delete($mine);
        $this->assertNull($mine->fresh());
    }
}
