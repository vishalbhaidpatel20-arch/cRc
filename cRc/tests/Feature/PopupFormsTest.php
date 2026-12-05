<?php

namespace Tests\Feature\PopupFormsTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\Ticket;
use App\Models\User;

const REOPENS = '/<dialog [^>]*\bdata-open\b/';

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->agent = User::factory()->agent()->create(['full_name' => 'Pop Agent']);
});

function reopened(string $html): int
{
    return preg_match_all(REOPENS, $html);
}

test('users page has the new agent popup', function () {
    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()
        ->assertSee('<dialog id="user-modal"', false)
        ->assertSee('id="new-user-link"', false)->assertSee('data-modal="user-modal"', false)
        ->assertSee('action="'.route('admin.users.store').'"', false)
        ->assertSee('name="_modal" value="user"', false)
        ->assertSee('name="full_name"', false)->assertSee('name="password_confirmation"', false)
        ->assertSee('href="'.route('admin.users.create').'"', false);
});

test('creating an agent returns to the list with the row highlighted', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'full_name' => 'Brand New', 'email' => 'brand.new@example.com', 'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1', 'all_companies' => '1', '_modal' => 'user',
    ]);

    $agent = User::where('email', 'brand.new@example.com')->firstOrFail();
    $response->assertRedirect(route('admin.users.index'))->assertSessionHas('highlight', $agent->user_id);

    $this->get(route('admin.users.index'))->assertSee('Brand New')->assertSee('class="row-new"', false)
        ->assertSee('Agent Brand New created.');
});

test('a failed new agent submit reopens the popup with input and errors', function () {
    $this->actingAs($this->admin)->from(route('admin.users.index'))->post(route('admin.users.store'), [
        'full_name' => 'Half Done', 'email' => 'half@example.com', 'password' => 'short',
        'password_confirmation' => 'different', 'all_companies' => '1', '_modal' => 'user',
    ])->assertRedirect(route('admin.users.index'));

    $html = $this->get(route('admin.users.index'))->getContent();

    expect(reopened($html))->toBe(1);
    $this->assertStringContainsString('value="Half Done"', $html);
    $this->assertStringContainsString('value="half@example.com"', $html);
    $this->assertStringContainsString('class="error"', $html);
    $this->assertDatabaseMissing('users', ['email' => 'half@example.com']);
});

test('agents cannot open or post to the user popup', function () {
    $this->actingAs($this->agent)->get(route('admin.users.index'))->assertForbidden();
    $this->post(route('admin.users.store'), ['full_name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'all_companies' => '1', '_modal' => 'user'])
        ->assertForbidden();
});

test('contacts page has the new contact popup for admins only', function () {
    Company::factory()->create(['name' => 'Pop Company']);
    ProductModule::create(['name' => 'Module 1']);

    $this->actingAs($this->admin)->get(route('contacts.index'))->assertOk()
        ->assertSee('<dialog id="contact-modal"', false)->assertSee('name="_modal" value="contact"', false)
        ->assertSee('data-modal="contact-modal"', false)
        ->assertSee('name="company_id"', false)->assertSee('Pop Company')->assertSee('name="modules[]"', false)
        ->assertSee('name="preferred_time"', false)->assertSee('name="is_primary"', false);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->agent)->get(route('contacts.index'))->assertOk()
        ->assertDontSee('contact-modal')->assertDontSee('+ New contact');
});

test('the contact popup only offers active companies', function () {
    Company::factory()->create(['name' => 'Live Company']);
    Company::factory()->inactive()->create(['name' => 'Dormant Company']);

    $html = $this->actingAs($this->admin)->get(route('contacts.index'))->getContent();
    $modal = substr($html, strpos($html, '<dialog id="contact-modal"'));

    $this->assertStringContainsString('Live Company', $modal);
    $this->assertStringNotContainsString('Dormant Company', $modal);
});

test('creating a contact returns to the list highlighted with modules saved', function () {
    $company = Company::factory()->create();
    $module = ProductModule::create(['name' => 'Module 1']);

    $response = $this->actingAs($this->admin)->post(route('contacts.store'), [
        'company_id' => $company->company_id, 'full_name' => 'Pop Person', 'email' => 'pop.person@example.com',
        'product_role' => 'end_user', 'preferred_channel' => 'call', 'modules' => [$module->module_id], '_modal' => 'contact',
    ]);

    $contact = Contact::where('email', 'pop.person@example.com')->firstOrFail();
    $response->assertRedirect(route('contacts.index'))->assertSessionHas('highlight', $contact->contact_id);
    expect($contact->modules()->count())->toBe(1);

    $this->get(route('contacts.index'))->assertSee('Pop Person')->assertSee('class="row-new"', false)
        ->assertSee('Contact Pop Person created.');
});

test('a new contact that sorts late is shown on its page', function () {
    $company = Company::factory()->create();
    foreach (range(1, 25) as $i) {
        Contact::factory()->for($company)->create(['full_name' => sprintf('Alpha %02d', $i)]);
    }

    $this->actingAs($this->admin)->post(route('contacts.store'), [
        'company_id' => $company->company_id, 'full_name' => 'Zulu Last', 'email' => 'zulu@example.com',
        'product_role' => 'end_user', 'preferred_channel' => 'email',
    ])->assertRedirect(route('contacts.index', ['page' => 2]));

    $this->get(route('contacts.index', ['page' => 2]))->assertSee('Zulu Last')->assertSee('class="row-new"', false);
});

test('a failed new contact submit reopens the popup', function () {
    $company = Company::factory()->create();
    Contact::factory()->for($company)->create(['email' => 'taken@example.com']);

    $this->actingAs($this->admin)->from(route('contacts.index'))->post(route('contacts.store'), [
        'company_id' => $company->company_id, 'full_name' => 'Typed Name', 'email' => 'taken@example.com',
        'product_role' => 'end_user', 'preferred_channel' => 'call', '_modal' => 'contact',
    ])->assertRedirect(route('contacts.index'));

    $html = $this->get(route('contacts.index'))->getContent();

    expect(reopened($html))->toBe(1);
    $this->assertStringContainsString('value="Typed Name"', $html);
    $this->assertStringContainsString('has already been taken', $html);
});

test('add contact link on a company opens the popup with that company selected', function () {
    $company = Company::factory()->create(['name' => 'Preselected Co']);
    Company::factory()->create(['name' => 'Other Co']);

    $this->actingAs($this->admin)->get(route('companies.show', $company))
        ->assertSee(e(route('contacts.index', ['new' => 1, 'company_id' => $company->company_id])), false);

    $html = $this->get(route('contacts.index', ['new' => 1, 'company_id' => $company->company_id]))->getContent();

    expect(reopened($html))->toBe(1, 'the pop-up opens by itself');
    expect(substr($html, strpos($html, '<dialog id="contact-modal"')))->toMatch('/<option value="'.$company->company_id.'"\s+selected>Preselected Co/');
});

test('the contact popup does not open on a plain visit', function () {
    expect(reopened($this->actingAs($this->admin)->get(route('contacts.index'))->getContent()))->toBe(0);
});

test('tickets page has the new ticket popup for admins and agents', function () {
    $contact = Contact::factory()->create(['full_name' => 'Pickable Person']);

    $this->actingAs($this->admin)->get(route('tickets.index'))->assertOk()
        ->assertSee('<dialog id="ticket-modal"', false)->assertSee('name="_modal" value="ticket"', false)
        ->assertSee('data-modal="ticket-modal"', false)->assertSee('Pickable Person')->assertSee('name="assigned_to"', false);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->agent)->get(route('tickets.index'))->assertOk()
        ->assertSee('<dialog id="ticket-modal"', false)->assertSee('will be assigned to you')->assertDontSee('name="assigned_to"', false);
});

test('creating a ticket returns to the list highlighted', function () {
    $contact = Contact::factory()->create();

    $response = $this->actingAs($this->admin)->post(route('tickets.store'), [
        'contact_id' => $contact->contact_id, 'topic' => 'bug', 'priority' => 'high', 'title' => 'Pop-up ticket', '_modal' => 'ticket',
    ]);

    $ticket = Ticket::firstOrFail();
    $response->assertRedirect(route('tickets.index'))->assertSessionHas('highlight', $ticket->ticket_id);
    $this->get(route('tickets.index'))->assertSee('Pop-up ticket')->assertSee('class="row-new"', false)
        ->assertSee("Ticket {$ticket->ticket_no} created.");
});

test('an agent creating a ticket sees it on their list', function () {
    $contact = Contact::factory()->create();
    $this->workAt($this->agent, $contact);

    // agents open tickets only for contacts of companies they work with
    $this->actingAs($this->agent)->post(route('tickets.store'), [
        'contact_id' => $contact->contact_id, 'topic' => 'query', 'priority' => 'low', 'title' => 'Agent pop-up ticket', '_modal' => 'ticket',
    ])->assertRedirect(route('tickets.index'));

    $this->get(route('tickets.index'))->assertSee('Agent pop-up ticket')->assertSee('class="row-new"', false);
});

test('a new ticket lands on the page where it sits in priority order', function () {
    $contact = Contact::factory()->create();
    Ticket::factory()->count(25)->unassigned()->priority('critical')->create();

    // 25 criticals come first: a new LOW ticket belongs on page 2.
    $this->actingAs($this->admin)->post(route('tickets.store'), [
        'contact_id' => $contact->contact_id, 'topic' => 'query', 'priority' => 'low', 'title' => 'Low and late',
    ])->assertRedirect(route('tickets.index', ['page' => 2]));
    $this->get(route('tickets.index', ['page' => 2]))->assertSee('Low and late')->assertSee('class="row-new"', false);

    // A new CRITICAL ticket is the newest critical, so it sorts after the 25 older ones: page 2.
    $this->post(route('tickets.store'), [
        'contact_id' => $contact->contact_id, 'topic' => 'bug', 'priority' => 'critical', 'title' => 'Newest critical',
    ])->assertRedirect(route('tickets.index', ['page' => 2]));
});

test('a new ticket on a short list stays on page one', function () {
    Ticket::factory()->count(3)->unassigned()->create();

    $this->actingAs($this->admin)->post(route('tickets.store'), [
        'contact_id' => Contact::factory()->create()->contact_id, 'topic' => 'query', 'priority' => 'medium', 'title' => 'Short list',
    ])->assertRedirect(route('tickets.index'));
});

test('the page count ignores resolved tickets and other agents tickets for an agent', function () {
    $other = User::factory()->agent()->create();
    Ticket::factory()->count(30)->assignedTo($other)->priority('critical')->create();
    // not visible to $agent
    Ticket::factory()->count(30)->assignedTo($this->agent)->priority('critical')->resolved()->create();
    // resolved: not in the list
    $contact = Contact::factory()->create();
    $this->workAt($this->agent, $contact);

    $this->actingAs($this->agent)->post(route('tickets.store'), [
        'contact_id' => $contact->contact_id, 'topic' => 'query', 'priority' => 'low', 'title' => 'Mine alone',
    ])->assertRedirect(route('tickets.index'));
});

test('a failed new ticket submit reopens the popup', function () {
    $this->actingAs($this->admin)->from(route('tickets.index'))->post(route('tickets.store'), [
        'contact_id' => '', 'topic' => 'query', 'priority' => 'low', 'title' => 'No contact chosen', '_modal' => 'ticket',
    ])->assertRedirect(route('tickets.index'));

    $html = $this->get(route('tickets.index'))->getContent();

    expect(reopened($html))->toBe(1);
    $this->assertStringContainsString('value="No contact chosen"', $html);
    $this->assertDatabaseCount('tickets', 0);
});

test('new ticket links open the popup with the contact selected', function () {
    $contact = Contact::factory()->create(['full_name' => 'Linked Person']);
    $this->workAt($this->agent, $contact);

    $this->actingAs($this->agent)->get(route('contacts.show', $contact))
        ->assertSee(e(route('tickets.index', ['new' => 1, 'contact_id' => $contact->contact_id])), false);
    $this->get(route('agent.dashboard'))->assertSee(route('tickets.index', ['new' => 1]), false);

    $html = $this->get(route('tickets.index', ['new' => 1, 'contact_id' => $contact->contact_id]))->getContent();
    expect(reopened($html))->toBe(1);
    expect($html)->toMatch('/<option value="'.$contact->contact_id.'"\s+selected>Linked Person/');
});

test('templates page has a create popup and an edit popup per template', function () {
    $a = MessageTemplate::factory()->create(['name' => 'Alpha tpl']);
    $b = MessageTemplate::factory()->create(['name' => 'Beta tpl']);

    $this->actingAs($this->admin)->get(route('templates.index'))->assertOk()
        ->assertSee('<dialog id="template-modal"', false)->assertSee('data-modal="template-modal"', false)
        ->assertSee('<dialog id="template-edit-'.$a->template_id.'"', false)
        ->assertSee('<dialog id="template-edit-'.$b->template_id.'"', false)
        ->assertSee('data-modal="template-edit-'.$a->template_id.'"', false);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->agent)->get(route('templates.index'))->assertOk()
        ->assertDontSee('<dialog', false)->assertDontSee('+ New template');
});

test('creating a template returns to the list highlighted', function () {
    $response = $this->actingAs($this->admin)->post(route('templates.store'), [
        'name' => 'Pop template', 'category' => 'bug', 'channel' => 'email', 'subject' => 'Hi {{name}}', 'body' => 'Dear {{name}}', '_modal' => 'template-new',
    ]);

    $tpl = MessageTemplate::where('name', 'Pop template')->firstOrFail();
    $response->assertRedirect(route('templates.index'))->assertSessionHas('highlight', $tpl->template_id);
    $this->get(route('templates.index'))->assertSee('Pop template')->assertSee('class="row-new"', false)->assertSee('Template Pop template created.');
});

test('editing a template from its popup saves and highlights it', function () {
    $tpl = MessageTemplate::factory()->create(['name' => 'Old name']);

    $this->actingAs($this->admin)->put(route('templates.update', $tpl), [
        'name' => 'New name', 'category' => 'general', 'channel' => 'email', 'subject' => 'S', 'body' => 'B {{name}}', '_modal' => 'template-edit-'.$tpl->template_id,
    ])->assertRedirect(route('templates.index'))->assertSessionHas('highlight', $tpl->template_id);

    expect($tpl->fresh()->name)->toBe('New name');
});

test('a failed template edit reopens only that templates popup with its own input', function () {
    $a = MessageTemplate::factory()->create(['name' => 'Alpha tpl', 'body' => 'Alpha body {{name}}']);
    $b = MessageTemplate::factory()->create(['name' => 'Beta tpl', 'body' => 'Beta body {{name}}']);

    $this->actingAs($this->admin)->from(route('templates.index'))->put(route('templates.update', $b), [
        'name' => 'Edited beta', 'category' => 'general', 'channel' => 'email', 'subject' => 'S', 'body' => 'Bad {{nickname}}',
        '_modal' => 'template-edit-'.$b->template_id,
    ])->assertRedirect(route('templates.index'));

    $html = $this->get(route('templates.index'))->getContent();

    expect(reopened($html))->toBe(1, 'exactly one pop-up reopens');
    $this->assertStringContainsString('Unknown placeholder', $html);
    expect(substr_count($html, 'Unknown placeholder(s)'))->toBe(1, 'the error shows only in the submitted pop-up');
    $this->assertStringContainsString('value="Edited beta"', $html);
    $this->assertStringContainsString('Alpha body {{name}}', $html, "Alpha's pop-up keeps its own text");
    expect($b->fresh()->name)->toBe('Beta tpl');
});

test('a failed new template does not leak into the edit popups', function () {
    $a = MessageTemplate::factory()->create(['name' => 'Alpha tpl']);

    $this->actingAs($this->admin)->from(route('templates.index'))->post(route('templates.store'), [
        'name' => 'Typed new one', 'category' => 'general', 'channel' => 'email', 'subject' => 'S', 'body' => 'Bad {{oops}}', '_modal' => 'template-new',
    ]);

    $html = $this->get(route('templates.index'))->getContent();
    $edit = substr($html, $start = strpos($html, '<dialog id="template-edit-'.$a->template_id), strpos($html, '</dialog>', $start) - $start);

    $this->assertStringContainsString('value="Typed new one"', $html);
    $this->assertStringNotContainsString('Typed new one', $edit, "the edit pop-up must not pick up the new template's typed values");
    $this->assertStringContainsString('value="Alpha tpl"', $edit);
});

test('the stand alone template pages still work', function () {
    $tpl = MessageTemplate::factory()->create(['name' => 'Standalone tpl']);
    $this->actingAs($this->admin);

    $this->get(route('templates.create'))->assertOk()->assertSee('New template');
    $this->get(route('templates.edit', $tpl))->assertOk()->assertSee('Standalone tpl');
});

test('company page edits in a popup and stays on the page', function () {
    $company = Company::factory()->create(['name' => 'Edit Me Co', 'city' => 'Old City']);

    $this->actingAs($this->admin)->get(route('companies.show', $company))
        ->assertSee('<dialog id="company-edit-modal"', false)->assertSee('data-modal="company-edit-modal"', false)
        ->assertSee('action="'.route('companies.update', $company).'"', false)->assertSee('value="Old City"', false);

    $this->put(route('companies.update', $company), ['name' => 'Edited Co', 'city' => 'New City', '_modal' => 'company-edit'])
        ->assertRedirect(route('companies.show', $company));
    $this->get(route('companies.show', $company))->assertSee('Edited Co')->assertSee('New City');
});

test('a failed company edit reopens its popup', function () {
    Company::factory()->create(['name' => 'Taken']);
    $company = Company::factory()->create(['name' => 'Mine']);

    $this->actingAs($this->admin)->from(route('companies.show', $company))
        ->put(route('companies.update', $company), ['name' => 'Taken', '_modal' => 'company-edit'])
        ->assertRedirect(route('companies.show', $company));

    $html = $this->get(route('companies.show', $company))->getContent();
    expect(reopened($html))->toBe(1);
    $this->assertStringContainsString('has already been taken', $html);
    expect($company->fresh()->name)->toBe('Mine');
});

test('company page has no edit popup for agents', function () {
    $company = Company::factory()->create();
    $this->workAt($this->agent, $company);

    $this->actingAs($this->agent)->get(route('companies.show', $company))
        ->assertOk()->assertDontSee('company-edit-modal')->assertDontSee('<dialog', false);
});

test('contact page edits in a popup with modules and stays on the page', function () {
    $contact = Contact::factory()->create(['full_name' => 'Edit Me']);
    $m = ProductModule::create(['name' => 'Module 1']);

    $this->actingAs($this->admin)->get(route('contacts.show', $contact))
        ->assertSee('<dialog id="contact-edit-modal"', false)->assertSee('data-modal="contact-edit-modal"', false)
        ->assertSee('action="'.route('contacts.update', $contact).'"', false)->assertSee('Module 1');

    $this->put(route('contacts.update', $contact), [
        'company_id' => $contact->company_id, 'full_name' => 'Edited Person', 'email' => $contact->email,
        'product_role' => 'finance', 'preferred_channel' => 'meeting', 'modules' => [$m->module_id], '_modal' => 'contact-edit',
    ])->assertRedirect(route('contacts.show', $contact));

    $this->get(route('contacts.show', $contact))->assertSee('Edited Person')->assertSee('Finance');
    expect($contact->modules()->count())->toBe(1);
});

test('contact page has no edit popup for agents', function () {
    $contact = Contact::factory()->create();
    $this->workAt($this->agent, $contact);

    $this->actingAs($this->agent)->get(route('contacts.show', $contact))
        ->assertOk()->assertDontSee('contact-edit-modal')->assertDontSee('Edit contact');
});

test('ticket page edits in a popup and stays on the page', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create(['title' => 'Before edit']);

    $this->actingAs($this->agent)->get(route('tickets.show', $ticket))
        ->assertSee('<dialog id="ticket-edit-modal"', false)->assertSee('data-modal="ticket-edit-modal"', false)
        ->assertSee('action="'.route('tickets.update', $ticket).'"', false)->assertSee('value="Before edit"', false);

    $this->put(route('tickets.update', $ticket), [
        'topic' => 'bug', 'priority' => 'critical', 'status' => 'in_progress', 'title' => 'After edit', '_modal' => 'ticket-edit',
    ])->assertRedirect(route('tickets.show', $ticket));

    $this->get(route('tickets.show', $ticket))->assertSee('After edit');
});

test('a failed ticket edit reopens its popup', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create(['title' => 'Keep me']);

    $this->actingAs($this->agent)->from(route('tickets.show', $ticket))
        ->put(route('tickets.update', $ticket), ['topic' => 'bug', 'priority' => 'low', 'status' => 'open', 'title' => '', '_modal' => 'ticket-edit'])
        ->assertRedirect(route('tickets.show', $ticket));

    expect(reopened($this->get(route('tickets.show', $ticket))->getContent()))->toBe(1);
    expect($ticket->fresh()->title)->toBe('Keep me');
});

test('the stand alone create pages still work without javascript', function () {
    $this->actingAs($this->admin);

    foreach (['companies.create', 'contacts.create', 'tickets.create', 'admin.users.create', 'templates.create'] as $route) {
        $this->get(route($route))->assertOk();
    }
});

test('every popup dialog is self contained', function () {
    $this->actingAs($this->admin);

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'admin.users.index', 'templates.index'] as $route) {
        $html = $this->get(route($route))->getContent();

        $this->assertStringContainsString('<dialog', $html, $route);
        $this->assertStringContainsString('data-close', $html, "$route has a Cancel/close button");
        $this->assertStringContainsString('name="_token"', $html, "$route dialog carries a CSRF token");
        expect(substr_count($html, '</dialog>'))->toBe(substr_count($html, '<dialog'), "$route dialogs are closed");
    }
});
