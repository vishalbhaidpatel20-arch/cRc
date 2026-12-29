<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('the three list tables have a pin button on every row without a pin column', function () {
    $company = Company::factory()->create();
    $contact = Contact::factory()->create(['company_id' => $company->company_id]);
    $talk = Interaction::factory()->create(['contact_id' => $contact->contact_id]);
    $this->actingAs(User::factory()->admin()->create());

    foreach ([
        'companies.index' => ['company', $company->company_id],
        'contacts.index' => ['contact', $contact->contact_id],
        'interactions.index' => ['interaction', $talk->interaction_id],
    ] as $route => [$type, $id]) {
        $this->get(route($route))->assertOk()
            ->assertDontSee('>Pin</th>', false)   // no column of its own: the button sits in the name cell
            ->assertSee('data-pin="'.$type.'" data-id="'.$id.'"', false)
            ->assertSee('aria-pressed="false" aria-label="Pin to top"', false)
            ->assertDontSee('js/pins.js', false);
    }
});

test('the other data tables have pin buttons too', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($agent)->create();
    $queued = Ticket::factory()->create(['assigned_to' => null]);
    $template = MessageTemplate::factory()->create();
    $module = ProductModule::create(['name' => 'Billing']);
    $this->actingAs($admin);

    foreach ([
        route('tickets.index') => ['ticket', $ticket->ticket_id],
        route('admin.dashboard') => ['ticket', $queued->ticket_id],
        route('admin.progress') => ['user', $agent->user_id],
        route('admin.users.index') => ['user', $agent->user_id],
        route('admin.users.show', $agent) => ['ticket', $ticket->ticket_id],
        route('companies.show', $ticket->company_id) => ['ticket', $ticket->ticket_id],
        route('templates.index') => ['template', $template->template_id],
        route('admin.modules.index') => ['module', $module->module_id],
    ] as $url => [$type, $id]) {
        $this->get($url)->assertOk()->assertSee('data-pin="'.$type.'" data-id="'.$id.'"', false);
    }
});

test('pins are not stored in the database', function () {
    expect(Schema::hasTable('pins'))->toBeFalse();
});
