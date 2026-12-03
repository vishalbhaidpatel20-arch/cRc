<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The header search searches only the module being used: the Support Desk, or the CRM Desk (sample data). */
class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_header_search_follows_the_module_of_the_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="global-search"', false)
            ->assertSee('<input type="hidden" name="module" value="support">', false)
            ->assertSee('placeholder="Search Support Desk…"', false);

        $this->get(route('crm.dashboard'))->assertOk()
            // no module class on the form: partial.js copies only its inside, so a class would stay "crm" on Support pages
            ->assertSee('<form id="global-search" class="gsearch" method="GET"', false)
            ->assertSee('<input type="hidden" name="module" value="crm">', false)
            ->assertSee('placeholder="Search CRM Desk…"', false);

        $this->get(route('search', ['module' => 'crm', 'q' => 'lead']))->assertOk()   // the results page keeps its module
            ->assertSee('<input type="hidden" name="module" value="crm">', false);
    }

    public function test_support_search_finds_tickets_companies_contacts_and_users_for_admins(): void
    {
        $company = Company::factory()->create(['name' => 'Zephyr Mills']);
        $contact = Contact::factory()->for($company)->create(['full_name' => 'Zephyr Contact']);
        $ticket = Ticket::factory()->create(['contact_id' => $contact->contact_id, 'company_id' => $company->company_id, 'title' => 'Zephyr login fails']);
        User::factory()->agent()->create(['full_name' => 'Zephyr Agent']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('search', ['q' => 'zephyr', 'module' => 'support', 'preview' => 1]))->assertOk()
            // all four start with "zephyr": on a tie people come first, then companies, then tickets
            ->assertSeeTextInOrder(['Users', 'Zephyr Agent', 'Contacts', 'Zephyr Contact', 'Companies', 'Zephyr Mills', 'Tickets', $ticket->ticket_no]);
    }

    public function test_agents_only_find_what_they_may_open(): void
    {
        $agent = User::factory()->agent()->create();
        $mine = Ticket::factory()->assignedTo($agent)->create(['title' => 'Quasar mine']);
        $other = Ticket::factory()->create(['title' => 'Quasar not mine']);
        Company::whereKey($other->company_id)->update(['name' => 'Quasar Hidden Co']);
        User::factory()->agent()->create(['full_name' => 'Quasar Colleague']);

        $this->actingAs($agent)->get(route('search', ['q' => 'quasar']))->assertOk()
            ->assertSeeText('Quasar mine')->assertDontSeeText('Quasar not mine')->assertDontSeeText('Quasar Hidden Co')
            ->assertDontSeeText('Quasar Colleague');   // no Users group for agents
    }

    public function test_crm_search_looks_only_in_the_crm_desk(): void
    {
        $company = Company::factory()->create(['name' => 'Example Foods Support Copy']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('search', ['q' => 'example foods', 'module' => 'crm']))->assertOk()
            ->assertSeeText('Search CRM Desk')->assertSeeText('Sample Lead One')->assertSeeText('Annual licence renewal')
            ->assertDontSeeText($company->name);

        $this->get(route('search', ['q' => 'example foods', 'module' => 'support']))->assertOk()
            ->assertSeeText($company->name)->assertDontSeeText('Sample Lead One');
    }

    public function test_the_preview_is_only_the_dropdown_list(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('search', ['q' => 'demo', 'module' => 'crm', 'preview' => 1]))->assertOk()
            ->assertDontSee('<html', false)->assertSee('class="gs-results"', false)->assertSee('See all results in CRM Desk');
        $this->get(route('search', ['q' => 'x', 'preview' => 1]))->assertOk()->assertSee('Type at least 2 letters');
        $this->get(route('search', ['q' => 'nothing-like-this', 'preview' => 1]))->assertOk()->assertSee('Nothing in Support Desk matches');
    }

    public function test_names_that_start_with_the_text_come_first_like_autocomplete(): void
    {
        Ticket::factory()->create(['title' => 'Need help with a report']);   // also starts with "nee"
        Ticket::factory()->create(['title' => 'Login fails', 'description' => 'They need a new password']);
        User::factory()->agent()->create(['full_name' => 'Neel Trivedi']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('search', ['q' => 'nee', 'preview' => 1]))->assertOk()
            ->assertSeeTextInOrder(['Users', 'Neel Trivedi', 'Tickets', 'Need help with a report'])
            ->assertSee('<mark>Nee</mark>l Trivedi', false);   // the typed part is highlighted
    }
}
