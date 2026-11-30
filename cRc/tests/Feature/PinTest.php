<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Pin to top is browser-only (public/js/pins.js): this guards the markup it needs. Pinning itself is a browser matter. */
class PinTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_list_tables_have_a_pin_button_on_every_row_without_a_pin_column(): void
    {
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
                ->assertSee('js/pins.js', false);
        }
    }

    public function test_the_other_data_tables_have_pin_buttons_too(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $ticket = \App\Models\Ticket::factory()->assignedTo($agent)->create();
        $queued = \App\Models\Ticket::factory()->create(['assigned_to' => null]);
        $template = \App\Models\MessageTemplate::factory()->create();
        $module = \App\Models\ProductModule::create(['name' => 'Billing']);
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
    }

    public function test_pins_are_not_stored_in_the_database(): void
    {
        $this->assertFalse(Schema::hasTable('pins'));
    }
}
