<?php

namespace Tests\Feature\InteractionTest;

use App\Models\Contact;
use App\Models\Interaction;
use App\Models\MessageTemplate;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['full_name' => 'Boss Admin']);
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);

    // Both agents can see every contact made in these tests (access to contacts is tested in CompanyContactTest);
    // which CONVERSATIONS they see is still the real rule. Contact::withoutEvents() makes one nobody can see.
    $this->agentsWorkAtEveryNewContact($this->alice, $this->bob);
});

function logPayload(array $over = []): array
{
    return array_merge([
        'topic' => 'query', 'channel' => 'call', 'direction' => 'inbound',
        'summary' => 'Asked how to export the report.',
    ], $over);
}

test('agent logs a conversation from their ticket', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    $this->actingAs($this->alice)
        ->post(route('tickets.interactions.store', $ticket), logPayload(['contact_id' => $ticket->contact_id]))
        ->assertRedirect();

    $this->assertDatabaseHas('interactions', [
        'contact_id' => $ticket->contact_id, 'user_id' => $this->alice->user_id,
        'ticket_id' => $ticket->ticket_id, 'channel' => 'call', 'direction' => 'inbound',
    ]);
    $this->get(route('tickets.show', $ticket))->assertSee('Asked how to export the report.');
});

test('logging updates the contacts last contacted date', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();
    expect($ticket->contact->last_contacted_at)->toBeNull();

    $this->actingAs($this->alice)->post(route('tickets.interactions.store', $ticket), logPayload([
        'contact_id' => $ticket->contact_id, 'interaction_at' => now()->subHours(3)->format('Y-m-d\TH:i'),
    ]));

    expect($ticket->contact->fresh()->last_contacted_at)->not->toBeNull();
});

test('agent cannot log against another agents ticket', function () {
    $bobsTicket = Ticket::factory()->assignedTo($this->bob)->create();
    $queueTicket = Ticket::factory()->unassigned()->create();
    $this->actingAs($this->alice);

    $this->post(route('tickets.interactions.store', $bobsTicket), logPayload(['contact_id' => $bobsTicket->contact_id]))->assertNotFound();
    $this->post(route('tickets.interactions.store', $queueTicket), logPayload(['contact_id' => $queueTicket->contact_id]))->assertNotFound();
    $this->assertDatabaseCount('interactions', 0);
});

test('admin can log against any ticket', function () {
    $ticket = Ticket::factory()->assignedTo($this->bob)->create();

    $this->actingAs($this->admin)
        ->post(route('tickets.interactions.store', $ticket), logPayload(['contact_id' => $ticket->contact_id]))
        ->assertRedirect();

    $this->assertDatabaseHas('interactions', ['ticket_id' => $ticket->ticket_id, 'user_id' => $this->admin->user_id]);
});

test('ticket conversation contact must belong to the tickets company', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();
    $stranger = Contact::factory()->create();
    $sameCompanyInactive = Contact::factory()->inactive()->create(['company_id' => $ticket->company_id]);
    $sameCompany = Contact::factory()->create(['company_id' => $ticket->company_id]);
    $this->actingAs($this->alice);

    $this->post(route('tickets.interactions.store', $ticket), logPayload(['contact_id' => $stranger->contact_id]))
        ->assertSessionHasErrors('contact_id');
    $this->post(route('tickets.interactions.store', $ticket), logPayload(['contact_id' => $sameCompanyInactive->contact_id]))
        ->assertSessionHasErrors('contact_id');
    $this->assertDatabaseCount('interactions', 0);

    $this->post(route('tickets.interactions.store', $ticket), logPayload(['contact_id' => $sameCompany->contact_id]))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('interactions', 1);
});

test('agent cannot log with a contact of a company they do not work for', function () {
    $stranger = Contact::withoutEvents(fn () => Contact::factory()->create());

    $this->actingAs($this->alice)->post(route('contacts.interactions.store', $stranger), logPayload())->assertNotFound();
    $this->assertDatabaseCount('interactions', 0);
});

test('agent logs a conversation with a contact they can see without a ticket', function () {
    $contact = Contact::factory()->create();

    $this->actingAs($this->alice)
        ->post(route('contacts.interactions.store', $contact), logPayload(['topic' => 'general']))
        ->assertRedirect(route('contacts.show', $contact).'#conversations');

    $this->assertDatabaseHas('interactions', ['contact_id' => $contact->contact_id, 'ticket_id' => null, 'user_id' => $this->alice->user_id]);
    $this->get(route('contacts.show', $contact))->assertSee('Asked how to export the report.');
});

test('agent can link their own ticket from the contact page', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create();

    $this->actingAs($this->alice)
        ->post(route('contacts.interactions.store', $ticket->contact), logPayload(['ticket_id' => $ticket->ticket_id]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('interactions', ['ticket_id' => $ticket->ticket_id]);
});

test('agent cannot link a ticket that is not theirs from the contact page', function () {
    $bobsTicket = Ticket::factory()->assignedTo($this->bob)->create();
    $queueTicket = Ticket::factory()->unassigned()->create(['company_id' => $bobsTicket->company_id, 'contact_id' => $bobsTicket->contact_id]);
    $this->actingAs($this->alice);

    $this->post(route('contacts.interactions.store', $bobsTicket->contact), logPayload(['ticket_id' => $bobsTicket->ticket_id]))
        ->assertSessionHasErrors('ticket_id');
    $this->post(route('contacts.interactions.store', $bobsTicket->contact), logPayload(['ticket_id' => $queueTicket->ticket_id]))
        ->assertSessionHasErrors('ticket_id');
    $this->assertDatabaseCount('interactions', 0);
});

test('ticket must belong to the contacts company', function () {
    $contact = Contact::factory()->create();
    $elsewhere = Ticket::factory()->assignedTo($this->alice)->create();

    $this->actingAs($this->alice)
        ->post(route('contacts.interactions.store', $contact), logPayload(['ticket_id' => $elsewhere->ticket_id]))
        ->assertSessionHasErrors('ticket_id');
});

test('the contact page only offers the agents own tickets to link', function () {
    $contact = Contact::factory()->create();
    Ticket::factory()->assignedTo($this->alice)->create(['contact_id' => $contact->contact_id, 'company_id' => $contact->company_id, 'title' => 'Alice linkable']);
    Ticket::factory()->assignedTo($this->bob)->create(['contact_id' => $contact->contact_id, 'company_id' => $contact->company_id, 'title' => 'Bob hidden one']);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertSee('Alice linkable')->assertDontSee('Bob hidden one');
});

test('inactive contacts cannot be logged against', function () {
    $contact = Contact::factory()->inactive()->create();

    $this->actingAs($this->alice)->post(route('contacts.interactions.store', $contact), logPayload())
        ->assertSessionHasErrors('summary');
    $this->assertDatabaseCount('interactions', 0);
});

test('logging is validated', function () {
    $contact = Contact::factory()->create();
    $this->actingAs($this->alice);

    foreach ([
        ['summary' => ''], ['topic' => 'rant'], ['channel' => 'pigeon'], ['direction' => 'sideways'],
        ['interaction_at' => now()->addDay()->format('Y-m-d\TH:i')], ['interaction_at' => 'not a date'],
        ['summary' => str_repeat('x', 5001)],
    ] as $bad) {
        $this->post(route('contacts.interactions.store', $contact), logPayload($bad))
            ->assertSessionHasErrors(array_key_first($bad));
    }

    $this->assertDatabaseCount('interactions', 0);
});

test('the author always comes from the session', function () {
    $contact = Contact::factory()->create();

    $this->actingAs($this->alice)->post(route('contacts.interactions.store', $contact), logPayload([
        'user_id' => $this->bob->user_id, 'contact_id' => 99999,
    ]));

    $row = Interaction::firstOrFail();
    expect($row->user_id)->toBe($this->alice->user_id);
    expect($row->contact_id)->toBe($contact->contact_id);
});

test('the log is append only', function () {
    $i = Interaction::factory()->create();
    $this->actingAs($this->admin);

    $this->put("/interactions/{$i->interaction_id}", ['summary' => 'edited'])->assertStatus(404);
    $this->delete("/interactions/{$i->interaction_id}")->assertStatus(404);
    $this->assertDatabaseHas('interactions', ['interaction_id' => $i->interaction_id]);
});

test('summary is escaped in the page', function () {
    $contact = Contact::factory()->create();
    $this->actingAs($this->alice)->post(route('contacts.interactions.store', $contact), logPayload([
        'summary' => '<script>alert(1)</script>',
    ]));

    $this->get(route('contacts.show', $contact))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('agents read only conversations of their tickets and their own', function () {
    $alicesTicket = Ticket::factory()->assignedTo($this->alice)->create();
    $bobsTicket = Ticket::factory()->assignedTo($this->bob)->create();
    Interaction::factory()->create(['user_id' => $this->bob->user_id, 'summary' => 'Bob talked about invoices']);
    Interaction::factory()->create(['user_id' => $this->bob->user_id, 'ticket_id' => $bobsTicket->ticket_id, 'contact_id' => $bobsTicket->contact_id, 'summary' => 'Bob on his ticket']);
    Interaction::factory()->create(['user_id' => $this->bob->user_id, 'ticket_id' => $alicesTicket->ticket_id, 'contact_id' => $alicesTicket->contact_id, 'summary' => 'Bob earlier on her ticket']);
    Interaction::factory()->create(['user_id' => $this->alice->user_id, 'summary' => 'Alice talked about printers']);

    $this->actingAs($this->alice)->get(route('interactions.index'))->assertOk()
        ->assertSee('Alice talked about printers')     // she logged it
        ->assertSee('Bob earlier on her ticket')       // on her ticket, whoever logged it
        ->assertDontSee('Bob talked about invoices')
        ->assertDontSee('Bob on his ticket');

    // The admin reads the whole log.
    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin)->get(route('interactions.index'))
        ->assertSee('Bob talked about invoices')->assertSee('Bob on his ticket')->assertSee('Alice talked about printers');
});

test('log filters', function () {
    $contact = Contact::factory()->create(['full_name' => 'Findable Fiona']);
    Interaction::factory()->create(['user_id' => $this->alice->user_id, 'contact_id' => $contact->contact_id, 'channel' => 'whatsapp', 'topic' => 'bug', 'summary' => 'WA bug chat', 'interaction_at' => now()->subDays(2)]);
    Interaction::factory()->create(['user_id' => $this->bob->user_id, 'channel' => 'call', 'topic' => 'query', 'summary' => 'Phone query chat', 'interaction_at' => now()->subDays(10)]);
    $this->actingAs($this->admin);

    $this->get(route('interactions.index', ['channel' => 'whatsapp']))->assertSee('WA bug chat')->assertDontSee('Phone query chat');
    $this->get(route('interactions.index', ['topic' => 'query']))->assertSee('Phone query chat')->assertDontSee('WA bug chat');
    $this->get(route('interactions.index', ['user_id' => $this->bob->user_id]))->assertSee('Phone query chat')->assertDontSee('WA bug chat');
    $this->get(route('interactions.index', ['q' => 'Fiona']))->assertSee('WA bug chat')->assertDontSee('Phone query chat');
    $this->get(route('interactions.index', ['contact_id' => $contact->contact_id]))->assertSee('WA bug chat')->assertDontSee('Phone query chat');
    $this->get(route('interactions.index', ['from' => now()->subDays(3)->toDateString()]))->assertSee('WA bug chat')->assertDontSee('Phone query chat');
    $this->get(route('interactions.index', ['to' => now()->subDays(5)->toDateString()]))->assertSee('Phone query chat')->assertDontSee('WA bug chat');
    $this->get(route('interactions.index', ['from' => 'garbage']))->assertOk();
});

test('only mine filter and agents cannot filter by other users', function () {
    $alicesTicket = Ticket::factory()->assignedTo($this->alice)->create();
    Interaction::factory()->create(['user_id' => $this->alice->user_id, 'summary' => 'Mine alice entry']);

    // Bob logged this on Alice's ticket, so she can read it, but it is not hers.
    Interaction::factory()->create(['user_id' => $this->bob->user_id, 'ticket_id' => $alicesTicket->ticket_id, 'contact_id' => $alicesTicket->contact_id, 'summary' => 'Bobs entry here']);
    $this->actingAs($this->alice);

    $this->get(route('interactions.index', ['mine' => 1]))->assertSee('Mine alice entry')->assertDontSee('Bobs entry here');

    // The agent filter is an admin tool; for agents it is ignored.
    $this->get(route('interactions.index', ['user_id' => $this->bob->user_id]))->assertSee('Mine alice entry')->assertSee('Bobs entry here');
});

test('log hides the link to another agents ticket', function () {
    // Alice logged this while the ticket was hers; it has since moved to Bob. She keeps her own entry, not the ticket.
    $bobsTicket = Ticket::factory()->assignedTo($this->bob)->create();
    Interaction::factory()->create(['ticket_id' => $bobsTicket->ticket_id, 'user_id' => $this->alice->user_id, 'contact_id' => $bobsTicket->contact_id, 'summary' => 'Chat about bob ticket']);

    $this->actingAs($this->alice)->get(route('interactions.index'))
        ->assertSee('Chat about bob ticket')->assertSee('another agent&#39;s ticket', false)
        ->assertDontSee($bobsTicket->ticket_no);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->bob)->get(route('interactions.index'))->assertSee($bobsTicket->ticket_no);
});

test('guests cannot log or read', function () {
    $contact = Contact::factory()->create();
    $this->get(route('interactions.index'))->assertRedirect(route('login'));
    $this->post(route('contacts.interactions.store', $contact), logPayload())->assertRedirect(route('login'));
});

test('picking a template fills the message for the ticket and contact', function () {
    $ticket = Ticket::factory()->assignedTo($this->alice)->create(['title' => 'Printer jam']);
    $ticket->company->update(['name' => "O'Reilly LLC"]);
    $ticket->contact->update(['full_name' => 'Carla Client']);
    $tpl = MessageTemplate::factory()->create([
        'name' => 'Status update', 'subject' => 'Update on {{ticket_no}}',
        'body' => 'Hi {{name}} from {{company}}, {{agent_name}} here about {{ticket_title}}.',
    ]);

    $response = $this->actingAs($this->alice)->get(route('tickets.show', ['ticket' => $ticket, 'template' => $tpl->template_id]))
        ->assertOk()
        ->assertSee('Update on '.$ticket->ticket_no);

    $document = new \DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NONET);
    $message = (new \DOMXPath($document))->evaluate('string(//textarea[@name="summary"])');
    expect($message)->toBe("Hi Carla Client from O'Reilly LLC, Alice Agent here about Printer jam.");
});

test('template on the contact page leaves ticket placeholders visible', function () {
    $contact = Contact::factory()->create(['full_name' => 'Dev Contact']);
    $tpl = MessageTemplate::factory()->whatsapp()->create(['body' => 'Hi {{name}}, re {{ticket_no}}']);

    $this->actingAs($this->alice)->get(route('contacts.show', ['contact' => $contact, 'template' => $tpl->template_id]))
        ->assertSee('Hi Dev Contact, re {{ticket_no}}', false);
});

test('inactive or unknown templates are ignored', function () {
    $contact = Contact::factory()->create();
    $off = MessageTemplate::factory()->inactive()->create(['body' => 'Secret inactive body']);

    $this->actingAs($this->alice);
    $this->get(route('contacts.show', ['contact' => $contact, 'template' => $off->template_id]))->assertOk()->assertDontSee('Secret inactive body');
    $this->get(route('contacts.show', ['contact' => $contact, 'template' => 99999]))->assertOk();
    $this->get(route('contacts.show', ['contact' => $contact, 'template' => 'abc']))->assertOk();
});

test('a chosen template presets channel and topic', function () {
    $contact = Contact::factory()->create();
    $tpl = MessageTemplate::factory()->whatsapp()->create(['category' => 'follow_up', 'body' => 'Just checking in']);

    $html = $this->actingAs($this->alice)->get(route('contacts.show', ['contact' => $contact, 'template' => $tpl->template_id]))->getContent();

    expect($html)->toMatch('/<option value="whatsapp"\s+selected>/');
    expect($html)->toMatch('/<option value="follow_up"\s+selected>/');
    expect($html)->toMatch('/<option value="outbound"\s+selected>/');
});

test('admin manages templates and agents cannot', function () {
    $tpl = MessageTemplate::factory()->create(['name' => 'Existing']);
    $payload = ['name' => 'Fresh', 'category' => 'bug', 'channel' => 'email', 'subject' => 'Hello {{name}}', 'body' => 'Dear {{name}}'];

    $this->actingAs($this->alice);
    $this->get(route('templates.create'))->assertForbidden();
    $this->post(route('templates.store'), $payload)->assertForbidden();
    $this->get(route('templates.edit', $tpl))->assertForbidden();
    $this->put(route('templates.update', $tpl), $payload)->assertForbidden();
    $this->patch(route('templates.active', $tpl))->assertForbidden();
    $this->assertDatabaseMissing('message_templates', ['name' => 'Fresh']);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin);
    $this->post(route('templates.store'), $payload)->assertRedirect(route('templates.index'));
    $this->assertDatabaseHas('message_templates', ['name' => 'Fresh', 'is_active' => 1]);

    $this->put(route('templates.update', $tpl), array_merge($payload, ['name' => 'Renamed']))->assertSessionHasNoErrors();
    expect($tpl->fresh()->name)->toBe('Renamed');

    $this->patch(route('templates.active', $tpl));
    expect($tpl->fresh()->is_active)->toBeFalse();
    $this->delete("/templates/{$tpl->template_id}")->assertStatus(405);
});

test('template validation', function () {
    MessageTemplate::factory()->create(['name' => 'Taken', 'channel' => 'email']);
    $ok = ['name' => 'New one', 'category' => 'general', 'channel' => 'email', 'subject' => 'Subj', 'body' => 'Body {{name}}'];
    $this->actingAs($this->admin);

    $this->post(route('templates.store'), ['name' => 'Taken'] + $ok)->assertSessionHasErrors('name');

    // The same name is fine on the other channel.
    $this->post(route('templates.store'), ['name' => 'Taken', 'channel' => 'whatsapp', 'subject' => null] + $ok)->assertSessionHasNoErrors();
    $this->post(route('templates.store'), ['subject' => ''] + $ok)->assertSessionHasErrors('subject');
    $this->post(route('templates.store'), ['category' => 'rant'] + $ok)->assertSessionHasErrors('category');
    $this->post(route('templates.store'), ['channel' => 'sms'] + $ok)->assertSessionHasErrors('channel');
    $this->post(route('templates.store'), ['body' => ''] + $ok)->assertSessionHasErrors('body');
    $this->post(route('templates.store'), ['body' => 'Hi {{nickname}} and {{ ticket_no }}'] + $ok)->assertSessionHasErrors('body');
    $this->post(route('templates.store'), ['subject' => 'Re {{secret}}'] + $ok)->assertSessionHasErrors('body');
});

test('whatsapp templates drop the subject', function () {
    $this->actingAs($this->admin)->post(route('templates.store'), [
        'name' => 'WA note', 'category' => 'general', 'channel' => 'whatsapp', 'subject' => 'ignored', 'body' => 'Hi {{name}}',
    ]);

    expect(MessageTemplate::where('name', 'WA note')->firstOrFail()->subject)->toBeNull();
});

test('agents see only active templates admins can see inactive', function () {
    MessageTemplate::factory()->create(['name' => 'Live template']);
    MessageTemplate::factory()->inactive()->create(['name' => 'Retired template']);

    $this->actingAs($this->alice)->get(route('templates.index', ['status' => 'all']))
        ->assertSee('Live template')->assertDontSee('Retired template');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin)->get(route('templates.index', ['status' => 'all']))
        ->assertSee('Live template')->assertSee('Retired template');
});
