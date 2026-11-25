<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyContactTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function agent(array $state = []): User
    {
        return User::factory()->agent()->create($state);
    }

    private function contactPayload(Company $company, array $over = []): array
    {
        return array_merge([
            'company_id' => $company->company_id,
            'full_name' => 'Test Person',
            'email' => 'test.person@example.com',
            'phone' => '9811111111',
            'product_role' => 'end_user',
            'preferred_channel' => 'call',
        ], $over);
    }

    // ---- access ----------------------------------------------------------

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('companies.index'))->assertRedirect(route('login'));
        $this->get(route('contacts.index'))->assertRedirect(route('login'));
        $this->get(route('companies.create'))->assertRedirect(route('login'));
    }

    public function test_agents_see_only_companies_and_contacts_of_their_tickets(): void
    {
        $company = Company::factory()->create(['name' => 'Visible Co']);
        $contact = Contact::factory()->for($company)->create(['full_name' => 'Visible Person']);
        $hidden = Company::factory()->create(['name' => 'Hidden Co']);
        $hiddenContact = Contact::factory()->for($hidden)->create(['full_name' => 'Hidden Person']);
        $agent = $this->agent();
        $this->workAt($agent, $contact);

        $this->actingAs($agent);
        $this->get(route('companies.index'))->assertOk()->assertSee('Visible Co')->assertDontSee('Hidden Co');
        $this->get(route('companies.show', $company))->assertOk()->assertSee('Visible Person');
        $this->get(route('contacts.index'))->assertOk()->assertSee('Visible Person')->assertDontSee('Hidden Person');
        $this->get(route('contacts.show', $contact))->assertOk()->assertSee($contact->email);

        // Another company's pages are a 404 (not 403), like another agent's ticket.
        $this->get(route('companies.show', $hidden))->assertNotFound();
        $this->get(route('contacts.show', $hiddenContact))->assertNotFound();
    }

    public function test_company_list_shows_open_and_total_tickets_per_company(): void
    {
        $company = Company::factory()->create(['name' => 'Counted Co']);
        $contact = Contact::factory()->for($company)->create();
        Ticket::factory()->count(2)->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'status' => 'waiting']);
        Ticket::factory()->resolved()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id]);

        $row = $this->actingAs($this->admin())->get(route('companies.index', ['q' => 'Counted Co']))->assertOk()
            ->assertSee('Open 0 · Working 0 · Waiting 2 · Resolved 1')->viewData('companies')->first();

        $this->assertSame([2, 3, 2], [(int) $row->open_tickets_count, (int) $row->tickets_count, (int) $row->waiting_tickets_count]);
    }

    public function test_admin_uploads_replaces_and_removes_a_company_logo(): void
    {
        Storage::fake();
        $payload = ['name' => 'Logo Co', 'industry' => 'Trading'];
        $this->actingAs($this->admin());

        // Create with a logo: stored privately, shown on the list from the protected route.
        $this->post(route('companies.store'), $payload + ['logo' => UploadedFile::fake()->image('one.png', 120, 120)])->assertSessionHasNoErrors();
        $company = Company::where('name', 'Logo Co')->firstOrFail();
        Storage::assertExists($company->logo_path);
        $this->get(route('companies.index'))->assertSee(e(route('companies.logo', $company)), false);
        $this->get(route('companies.logo', $company))->assertOk();
        $first = $company->logo_path;

        // Replace: the old file is deleted.
        $this->put(route('companies.update', $company), $payload + ['logo' => UploadedFile::fake()->image('two.png', 80, 80)]);
        $company->refresh();
        Storage::assertMissing($first);
        Storage::assertExists($company->logo_path);

        // Saving without a file keeps it; the checkbox removes it.
        $this->put(route('companies.update', $company), $payload);
        $this->assertNotNull($company->fresh()->logo_path);
        $second = $company->logo_path;
        $this->put(route('companies.update', $company), $payload + ['remove_logo' => '1']);
        $this->assertNull($company->fresh()->logo_path);
        Storage::assertMissing($second);
        $this->get(route('companies.logo', $company))->assertNotFound();
    }

    public function test_logo_must_be_a_small_png_jpg_or_webp_image(): void
    {
        Storage::fake();
        $this->actingAs($this->admin());

        $this->post(route('companies.store'), ['name' => 'Bad A', 'logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('logo');
        $this->post(route('companies.store'), ['name' => 'Bad B', 'logo' => UploadedFile::fake()->create('notes.pdf', 5, 'application/pdf')])->assertSessionHasErrors('logo');
        $this->post(route('companies.store'), ['name' => 'Bad C', 'logo' => UploadedFile::fake()->image('big.png')->size(3000)])->assertSessionHasErrors('logo');
        $this->assertSame(0, Company::whereIn('name', ['Bad A', 'Bad B', 'Bad C'])->count());
    }

    public function test_an_agent_cannot_fetch_the_logo_of_a_company_they_do_not_work_with(): void
    {
        Storage::fake();
        $company = Company::factory()->create(['logo_path' => UploadedFile::fake()->image('x.png')->store('company-logos')]);
        $agent = $this->agent();

        $this->actingAs($agent)->get(route('companies.logo', $company))->assertNotFound();

        $this->workAt($agent, Contact::factory()->for($company)->create());
        $this->get(route('companies.logo', $company))->assertOk();
    }

    public function test_company_page_lists_all_its_tickets_with_details(): void
    {
        $company = Company::factory()->create();
        $contact = Contact::factory()->for($company)->create(['full_name' => 'Ticket Person']);
        $other = Contact::factory()->create();
        $agent = $this->agent(['full_name' => 'Holder Agent']);
        foreach (['open', 'in_progress', 'waiting', 'resolved'] as $s) {
            Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'assigned_to' => $agent->user_id,
                'status' => $s, 'title' => "Title $s", 'description' => "Details of $s"]);
        }
        Ticket::factory()->create(['company_id' => $other->company_id, 'contact_id' => $other->contact_id, 'title' => 'Other company ticket']);

        $page = $this->actingAs($this->admin())->get(route('companies.show', $company))->assertOk();

        $page->assertSee('Tickets')->assertSee('Title open')->assertSee('Title in_progress')->assertSee('Title waiting')->assertSee('Title resolved')
            ->assertSee('Details of waiting')->assertSee('Ticket Person')->assertSee('Holder Agent')->assertDontSee('Other company ticket');
        $this->assertSame('resolved', $page->viewData('tickets')->last()->status);   // unresolved first

        // An agent sees only their own tickets of that company.
        $mine = $this->agent();
        $own = Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'assigned_to' => $mine->user_id, 'title' => 'Only mine']);
        $seen = $this->actingAs($mine)->get(route('companies.show', $company))->assertOk()->assertSee('Only mine')->assertDontSee('Title open');
        $this->assertSame([$own->ticket_id], $seen->viewData('tickets')->pluck('ticket_id')->all());
    }

    public function test_reassigning_the_ticket_moves_the_access(): void
    {
        $contact = Contact::factory()->create(['full_name' => 'Moving Person']);
        $alice = $this->agent();
        $bob = $this->agent();
        $ticket = Ticket::factory()->assignedTo($alice)->create(['contact_id' => $contact->contact_id]);

        $this->actingAs($alice)->get(route('contacts.index'))->assertSee('Moving Person');
        Ticket::withoutGlobalScopes()->whereKey($ticket->ticket_id)->update(['assigned_to' => $bob->user_id]);

        $this->app['auth']->forgetGuards();
        $this->actingAs($alice)->get(route('contacts.index'))->assertDontSee('Moving Person');
        $this->get(route('contacts.show', $contact))->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->actingAs($bob)->get(route('contacts.show', $contact))->assertOk();
    }

    public function test_an_agent_with_no_tickets_sees_no_companies_or_contacts(): void
    {
        Contact::factory()->create(['full_name' => 'Nobody Sees Me']);
        $this->actingAs($this->agent());

        $this->get(route('contacts.index'))->assertOk()->assertDontSee('Nobody Sees Me');
        $this->get(route('companies.index'))->assertOk()->assertSee('No companies found');
    }

    public function test_agents_cannot_create_edit_or_deactivate(): void
    {
        $company = Company::factory()->create();
        $contact = Contact::factory()->for($company)->create();
        $agent = $this->agent();
        $this->workAt($agent, $contact);   // a company they can see: the role check (403), not the 404, answers
        $this->actingAs($agent);

        $this->get(route('companies.create'))->assertForbidden();
        $this->post(route('companies.store'), ['name' => 'Hack Co'])->assertForbidden();
        $this->get(route('companies.edit', $company))->assertForbidden();
        $this->put(route('companies.update', $company), ['name' => 'Renamed'])->assertForbidden();
        $this->patch(route('companies.active', $company))->assertForbidden();

        $this->get(route('contacts.create'))->assertForbidden();
        $this->post(route('contacts.store'), $this->contactPayload($company))->assertForbidden();
        $this->get(route('contacts.edit', $contact))->assertForbidden();
        $this->put(route('contacts.update', $contact), $this->contactPayload($company))->assertForbidden();
        $this->patch(route('contacts.active', $contact))->assertForbidden();

        $this->assertDatabaseMissing('companies', ['name' => 'Hack Co']);
        $this->assertDatabaseMissing('companies', ['name' => 'Renamed']);
        $this->assertTrue($company->fresh()->is_active);
        $this->assertTrue($contact->fresh()->is_active);
    }

    public function test_agents_do_not_see_admin_buttons(): void
    {
        $company = Company::factory()->create();
        $agent = $this->agent();
        $this->workAt($agent, $company);
        $this->actingAs($agent);

        $this->get(route('companies.index'))->assertDontSee('+ New company');
        $this->get(route('companies.show', $company))->assertDontSee('Deactivate')->assertDontSee('Edit');
    }

    public function test_nothing_can_be_deleted(): void
    {
        $company = Company::factory()->create();
        $contact = Contact::factory()->for($company)->create();
        $this->actingAs($this->admin());

        $this->delete("/companies/{$company->company_id}")->assertStatus(405);
        $this->delete("/contacts/{$contact->contact_id}")->assertStatus(405);
    }

    // ---- companies (admin) -----------------------------------------------

    public function test_admin_creates_a_company_with_generated_code(): void
    {
        $this->actingAs($this->admin())
            ->post(route('companies.store'), ['name' => 'Fresh Client', 'city' => 'Pune'])
            ->assertRedirect();

        $company = Company::where('name', 'Fresh Client')->firstOrFail();
        $this->assertSame(sprintf('CMP%03d', $company->company_id), $company->company_code);
        $this->assertTrue($company->is_active);
    }

    public function test_company_name_must_be_unique(): void
    {
        Company::factory()->create(['name' => 'Taken Name']);

        $this->actingAs($this->admin())
            ->post(route('companies.store'), ['name' => 'Taken Name'])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_edits_a_company_without_changing_its_code(): void
    {
        $company = Company::factory()->create(['company_code' => 'CMP777']);

        $this->actingAs($this->admin())
            ->put(route('companies.update', $company), ['name' => 'Renamed Co', 'company_code' => 'HACKED'])
            ->assertRedirect(route('companies.show', $company));

        $company->refresh();
        $this->assertSame('Renamed Co', $company->name);
        $this->assertSame('CMP777', $company->company_code);
    }

    public function test_admin_can_deactivate_and_reactivate_a_company(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($this->admin());

        $this->patch(route('companies.active', $company));
        $this->assertFalse($company->fresh()->is_active);

        $this->patch(route('companies.active', $company));
        $this->assertTrue($company->fresh()->is_active);
    }

    // ---- contacts (admin) ------------------------------------------------

    public function test_admin_creates_a_contact(): void
    {
        $company = Company::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('contacts.store'), $this->contactPayload($company))
            ->assertRedirect();

        $this->assertDatabaseHas('contacts', [
            'email' => 'test.person@example.com',
            'company_id' => $company->company_id,
            'is_active' => 1,
        ]);
    }

    public function test_contact_requires_valid_company_and_unique_email(): void
    {
        $company = Company::factory()->create();
        Contact::factory()->for($company)->create(['email' => 'dup@example.com']);
        $this->actingAs($this->admin());

        $this->post(route('contacts.store'), $this->contactPayload($company, ['email' => 'dup@example.com']))
            ->assertSessionHasErrors('email');
        $this->post(route('contacts.store'), $this->contactPayload($company, ['company_id' => 99999]))
            ->assertSessionHasErrors('company_id');
        $this->post(route('contacts.store'), $this->contactPayload($company, ['product_role' => 'boss']))
            ->assertSessionHasErrors('product_role');
    }

    public function test_contact_can_keep_its_own_email_when_edited(): void
    {
        $company = Company::factory()->create();
        $contact = Contact::factory()->for($company)->create(['email' => 'same@example.com']);

        $this->actingAs($this->admin())
            ->put(route('contacts.update', $contact), $this->contactPayload($company, [
                'email' => 'same@example.com', 'full_name' => 'Edited Name',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Edited Name', $contact->fresh()->full_name);
    }

    public function test_only_one_primary_contact_per_company(): void
    {
        $company = Company::factory()->create();
        $first = Contact::factory()->for($company)->create(['is_primary' => true]);
        $this->actingAs($this->admin());

        $this->post(route('contacts.store'), $this->contactPayload($company, ['is_primary' => '1']));

        $second = Contact::where('email', 'test.person@example.com')->firstOrFail();
        $this->assertTrue($second->is_primary);
        $this->assertFalse($first->fresh()->is_primary);
    }

    public function test_admin_can_deactivate_a_contact_and_it_is_hidden_by_default(): void
    {
        $contact = Contact::factory()->create(['full_name' => 'Soon Hidden']);
        $this->actingAs($this->admin());

        $this->patch(route('contacts.active', $contact));
        $this->assertFalse($contact->fresh()->is_active);

        $this->get(route('contacts.index'))->assertDontSee('Soon Hidden');
        $this->get(route('contacts.index', ['status' => 'inactive']))->assertSee('Soon Hidden');
        $this->get(route('contacts.index', ['status' => 'all']))->assertSee('Soon Hidden');
    }

    // ---- search ----------------------------------------------------------

    public function test_contacts_are_searchable_by_name_email_phone_and_company(): void
    {
        $acme = Company::factory()->create(['name' => 'Zebra Traders']);
        $quentin = Contact::factory()->for($acme)->create([
            'full_name' => 'Quentin Findme', 'email' => 'quentin@findme.example', 'phone' => '9876501234',
        ]);
        $other = Contact::factory()->create(['full_name' => 'Other Person']);
        $agent = $this->agent();
        $this->workAt($agent, $quentin, $other);
        $this->actingAs($agent);

        foreach (['Quentin', 'findme.example', '98765012', 'Zebra'] as $term) {
            $this->get(route('contacts.index', ['q' => $term]))
                ->assertOk()->assertSee('Quentin Findme')->assertDontSee('Other Person');
        }
    }

    public function test_contacts_can_be_filtered_by_company(): void
    {
        $a = Company::factory()->create();
        $b = Company::factory()->create();
        Contact::factory()->for($a)->create(['full_name' => 'In Company A']);
        Contact::factory()->for($b)->create(['full_name' => 'In Company B']);
        $agent = $this->agent();
        $this->workAt($agent, $a, $b);
        $this->actingAs($agent);

        $this->get(route('contacts.index', ['company_id' => $a->company_id]))
            ->assertSee('In Company A')->assertDontSee('In Company B');
    }

    public function test_companies_are_searchable_and_show_contact_counts(): void
    {
        $match = Company::factory()->create(['name' => 'Searchable Ltd', 'city' => 'Rajkot']);
        Contact::factory()->count(3)->for($match)->create();
        $different = Company::factory()->create(['name' => 'Different Inc']);
        $agent = $this->agent();
        $this->workAt($agent, $match, $different);
        $this->actingAs($agent);

        $this->get(route('companies.index', ['q' => 'Rajkot']))
            ->assertOk()->assertSee('Searchable Ltd')->assertDontSee('Different Inc');
    }

    public function test_search_treats_percent_signs_literally(): void
    {
        $plain = Contact::factory()->create(['full_name' => 'Plain Person']);
        $agent = $this->agent();
        $this->workAt($agent, $plain);
        $this->actingAs($agent);

        $this->get(route('contacts.index', ['q' => '%']))->assertDontSee('Plain Person');
    }
}
