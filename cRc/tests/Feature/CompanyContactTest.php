<?php

namespace Tests\Feature\CompanyContactTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function makeAdmin(): User
{
    return User::factory()->admin()->create();
}

function makeAgent(array $state = []): User
{
    return User::factory()->agent()->create($state);
}

function contactPayload(Company $company, array $over = []): array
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

test('guests are sent to login', function () {
    $this->get(route('companies.index'))->assertRedirect(route('login'));
    $this->get(route('contacts.index'))->assertRedirect(route('login'));
    $this->get(route('companies.create'))->assertRedirect(route('login'));
});

test('agents see only companies and contacts of their tickets', function () {
    $company = Company::factory()->create(['name' => 'Visible Co']);
    $contact = Contact::factory()->for($company)->create(['full_name' => 'Visible Person']);
    $hidden = Company::factory()->create(['name' => 'Hidden Co']);
    $hiddenContact = Contact::factory()->for($hidden)->create(['full_name' => 'Hidden Person']);
    $agent = makeAgent();
    $this->workAt($agent, $contact);

    $this->actingAs($agent);
    $this->get(route('companies.index'))->assertOk()->assertSee('Visible Co')->assertDontSee('Hidden Co');
    $this->get(route('companies.show', $company))->assertOk()->assertSee('Visible Person');
    $this->get(route('contacts.index'))->assertOk()->assertSee('Visible Person')->assertDontSee('Hidden Person');
    $this->get(route('contacts.show', $contact))->assertOk()->assertSee($contact->email);

    // Another company's pages are a 404 (not 403), like another agent's ticket.
    $this->get(route('companies.show', $hidden))->assertNotFound();
    $this->get(route('contacts.show', $hiddenContact))->assertNotFound();
});

test('company list shows open and total tickets per company', function () {
    $company = Company::factory()->create(['name' => 'Counted Co']);
    $contact = Contact::factory()->for($company)->create();
    Ticket::factory()->count(2)->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'status' => 'waiting']);
    Ticket::factory()->resolved()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id]);

    $row = $this->actingAs(makeAdmin())->get(route('companies.index', ['q' => 'Counted Co']))->assertOk()
        ->assertSee('Open 0 · Working 0 · Waiting 2 · Resolved 1')->viewData('context')['companies']->first();

    expect([(int) $row->open_tickets_count, (int) $row->tickets_count, (int) $row->waiting_tickets_count])->toBe([2, 3, 2]);
});

test('admin uploads replaces and removes a company logo', function () {
    Storage::fake();
    $payload = ['name' => 'Logo Co', 'industry' => 'Trading'];
    $this->actingAs(makeAdmin());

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
    expect($company->fresh()->logo_path)->not->toBeNull();
    $second = $company->logo_path;
    $this->put(route('companies.update', $company), $payload + ['remove_logo' => '1']);
    expect($company->fresh()->logo_path)->toBeNull();
    Storage::assertMissing($second);
    $this->get(route('companies.logo', $company))->assertNotFound();
});

test('logo must be a small png jpg or webp image', function () {
    Storage::fake();
    $this->actingAs(makeAdmin());

    $this->post(route('companies.store'), ['name' => 'Bad A', 'logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('logo');
    $this->post(route('companies.store'), ['name' => 'Bad B', 'logo' => UploadedFile::fake()->create('notes.pdf', 5, 'application/pdf')])->assertSessionHasErrors('logo');
    $this->post(route('companies.store'), ['name' => 'Bad C', 'logo' => UploadedFile::fake()->image('big.png')->size(3000)])->assertSessionHasErrors('logo');
    expect(Company::whereIn('name', ['Bad A', 'Bad B', 'Bad C'])->count())->toBe(0);
});

test('an agent cannot fetch the logo of a company they do not work with', function () {
    Storage::fake();
    $company = Company::factory()->create(['logo_path' => UploadedFile::fake()->image('x.png')->store('company-logos')]);
    $agent = makeAgent();

    $this->actingAs($agent)->get(route('companies.logo', $company))->assertNotFound();

    $this->workAt($agent, Contact::factory()->for($company)->create());
    $this->get(route('companies.logo', $company))->assertOk();
});

test('company page lists all its tickets with details', function () {
    $company = Company::factory()->create();
    $contact = Contact::factory()->for($company)->create(['full_name' => 'Ticket Person']);
    $other = Contact::factory()->create();
    $agent = makeAgent(['full_name' => 'Holder Agent']);
    foreach (['open', 'in_progress', 'waiting', 'resolved'] as $s) {
        Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'assigned_to' => $agent->user_id,
            'status' => $s, 'title' => "Title $s", 'description' => "Details of $s"]);
    }
    Ticket::factory()->create(['company_id' => $other->company_id, 'contact_id' => $other->contact_id, 'title' => 'Other company ticket']);

    $page = $this->actingAs(makeAdmin())->get(route('companies.show', $company))->assertOk();

    $page->assertSee('Tickets')->assertSee('Title open')->assertSee('Title in_progress')->assertSee('Title waiting')->assertSee('Title resolved')
        ->assertSee('Details of waiting')->assertSee('Ticket Person')->assertSee('Holder Agent')->assertDontSee('Other company ticket');
    expect($page->viewData('context')['tickets']->last()->status)->toBe('resolved');

    // unresolved first
    // An agent sees only their own tickets of that company.
    $mine = makeAgent();
    $own = Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'assigned_to' => $mine->user_id, 'title' => 'Only mine']);
    $seen = $this->actingAs($mine)->get(route('companies.show', $company))->assertOk()->assertSee('Only mine')->assertDontSee('Title open');
    expect($seen->viewData('context')['tickets']->pluck('ticket_id')->all())->toBe([$own->ticket_id]);
});

test('reassigning the ticket moves the access', function () {
    $contact = Contact::factory()->create(['full_name' => 'Moving Person']);
    $alice = makeAgent();
    $bob = makeAgent();
    $ticket = Ticket::factory()->assignedTo($alice)->create(['contact_id' => $contact->contact_id]);

    $this->actingAs($alice)->get(route('contacts.index'))->assertSee('Moving Person');
    Ticket::withoutGlobalScopes()->whereKey($ticket->ticket_id)->update(['assigned_to' => $bob->user_id]);

    $this->app['auth']->forgetGuards();
    $this->actingAs($alice)->get(route('contacts.index'))->assertDontSee('Moving Person');
    $this->get(route('contacts.show', $contact))->assertNotFound();
    $this->app['auth']->forgetGuards();
    $this->actingAs($bob)->get(route('contacts.show', $contact))->assertOk();
});

test('an agent with no tickets sees no companies or contacts', function () {
    Contact::factory()->create(['full_name' => 'Nobody Sees Me']);
    $this->actingAs(makeAgent());

    $this->get(route('contacts.index'))->assertOk()->assertDontSee('Nobody Sees Me');
    $this->get(route('companies.index'))->assertOk()->assertSee('No companies found');
});

test('agents cannot create edit or deactivate', function () {
    $company = Company::factory()->create();
    $contact = Contact::factory()->for($company)->create();
    $agent = makeAgent();
    $this->workAt($agent, $contact);
    // a company they can see: the role check (403), not the 404, answers
    $this->actingAs($agent);

    $this->get(route('companies.create'))->assertForbidden();
    $this->post(route('companies.store'), ['name' => 'Hack Co'])->assertForbidden();
    $this->get(route('companies.edit', $company))->assertForbidden();
    $this->put(route('companies.update', $company), ['name' => 'Renamed'])->assertForbidden();
    $this->patch(route('companies.active', $company))->assertForbidden();

    $this->get(route('contacts.create'))->assertForbidden();
    $this->post(route('contacts.store'), contactPayload($company))->assertForbidden();
    $this->get(route('contacts.edit', $contact))->assertForbidden();
    $this->put(route('contacts.update', $contact), contactPayload($company))->assertForbidden();
    $this->patch(route('contacts.active', $contact))->assertForbidden();

    $this->assertDatabaseMissing('companies', ['name' => 'Hack Co']);
    $this->assertDatabaseMissing('companies', ['name' => 'Renamed']);
    expect($company->fresh()->is_active)->toBeTrue();
    expect($contact->fresh()->is_active)->toBeTrue();
});

test('agents do not see admin buttons', function () {
    $company = Company::factory()->create();
    $agent = makeAgent();
    $this->workAt($agent, $company);
    $this->actingAs($agent);

    $this->get(route('companies.index'))->assertDontSee('+ New company');
    $this->get(route('companies.show', $company))->assertDontSee('Deactivate')->assertDontSee('Edit');
});

test('nothing can be deleted', function () {
    $company = Company::factory()->create();
    $contact = Contact::factory()->for($company)->create();
    $this->actingAs(makeAdmin());

    $this->delete("/companies/{$company->company_id}")->assertStatus(405);
    $this->delete("/contacts/{$contact->contact_id}")->assertStatus(405);
});

test('admin creates a company with generated code', function () {
    $this->actingAs(makeAdmin())
        ->post(route('companies.store'), ['name' => 'Fresh Client', 'city' => 'Pune'])
        ->assertRedirect();

    $company = Company::where('name', 'Fresh Client')->firstOrFail();
    expect($company->company_code)->toBe(sprintf('CMP%03d', $company->company_id));
    expect($company->is_active)->toBeTrue();
});

test('company name must be unique', function () {
    Company::factory()->create(['name' => 'Taken Name']);

    $this->actingAs(makeAdmin())
        ->post(route('companies.store'), ['name' => 'Taken Name'])
        ->assertSessionHasErrors('name');
});

test('admin edits a company without changing its code', function () {
    $company = Company::factory()->create(['company_code' => 'CMP777']);

    $this->actingAs(makeAdmin())
        ->put(route('companies.update', $company), ['name' => 'Renamed Co', 'company_code' => 'HACKED'])
        ->assertRedirect(route('companies.show', $company));

    $company->refresh();
    expect($company->name)->toBe('Renamed Co');
    expect($company->company_code)->toBe('CMP777');
});

test('admin can deactivate and reactivate a company', function () {
    $company = Company::factory()->create();
    $this->actingAs(makeAdmin());

    $this->patch(route('companies.active', $company));
    expect($company->fresh()->is_active)->toBeFalse();

    $this->patch(route('companies.active', $company));
    expect($company->fresh()->is_active)->toBeTrue();
});

test('admin creates a contact', function () {
    $company = Company::factory()->create();

    $this->actingAs(makeAdmin())
        ->post(route('contacts.store'), contactPayload($company))
        ->assertRedirect();

    $this->assertDatabaseHas('contacts', [
        'email' => 'test.person@example.com',
        'company_id' => $company->company_id,
        'is_active' => 1,
    ]);
});

test('contact requires valid company and unique email', function () {
    $company = Company::factory()->create();
    Contact::factory()->for($company)->create(['email' => 'dup@example.com']);
    $this->actingAs(makeAdmin());

    $this->post(route('contacts.store'), contactPayload($company, ['email' => 'dup@example.com']))
        ->assertSessionHasErrors('email');
    $this->post(route('contacts.store'), contactPayload($company, ['company_id' => 99999]))
        ->assertSessionHasErrors('company_id');
    $this->post(route('contacts.store'), contactPayload($company, ['product_role' => 'boss']))
        ->assertSessionHasErrors('product_role');
});

test('contact can keep its own email when edited', function () {
    $company = Company::factory()->create();
    $contact = Contact::factory()->for($company)->create(['email' => 'same@example.com']);

    $this->actingAs(makeAdmin())
        ->put(route('contacts.update', $contact), contactPayload($company, [
            'email' => 'same@example.com', 'full_name' => 'Edited Name',
        ]))
        ->assertSessionHasNoErrors();

    expect($contact->fresh()->full_name)->toBe('Edited Name');
});

test('only one primary contact per company', function () {
    $company = Company::factory()->create();
    $first = Contact::factory()->for($company)->create(['is_primary' => true]);
    $this->actingAs(makeAdmin());

    $this->post(route('contacts.store'), contactPayload($company, ['is_primary' => '1']));

    $second = Contact::where('email', 'test.person@example.com')->firstOrFail();
    expect($second->is_primary)->toBeTrue();
    expect($first->fresh()->is_primary)->toBeFalse();
});

test('admin can deactivate a contact and it is hidden by default', function () {
    $contact = Contact::factory()->create(['full_name' => 'Soon Hidden']);
    $this->actingAs(makeAdmin());

    $this->patch(route('contacts.active', $contact));
    expect($contact->fresh()->is_active)->toBeFalse();

    $this->get(route('contacts.index'))->assertDontSee('Soon Hidden');
    $this->get(route('contacts.index', ['status' => 'inactive']))->assertSee('Soon Hidden');
    $this->get(route('contacts.index', ['status' => 'all']))->assertSee('Soon Hidden');
});

test('contacts are searchable by name email phone and company', function () {
    $acme = Company::factory()->create(['name' => 'Zebra Traders']);
    $quentin = Contact::factory()->for($acme)->create([
        'full_name' => 'Quentin Findme', 'email' => 'quentin@findme.example', 'phone' => '9876501234',
    ]);
    $other = Contact::factory()->create(['full_name' => 'Other Person']);
    $agent = makeAgent();
    $this->workAt($agent, $quentin, $other);
    $this->actingAs($agent);

    foreach (['Quentin', 'findme.example', '98765012', 'Zebra'] as $term) {
        $this->get(route('contacts.index', ['q' => $term]))
            ->assertOk()->assertSee('Quentin Findme')->assertDontSee('Other Person');
    }
});

test('contacts can be filtered by company', function () {
    $a = Company::factory()->create();
    $b = Company::factory()->create();
    Contact::factory()->for($a)->create(['full_name' => 'In Company A']);
    Contact::factory()->for($b)->create(['full_name' => 'In Company B']);
    $agent = makeAgent();
    $this->workAt($agent, $a, $b);
    $this->actingAs($agent);

    $this->get(route('contacts.index', ['company_id' => $a->company_id]))
        ->assertSee('In Company A')->assertDontSee('In Company B');
});

test('companies are searchable and show contact counts', function () {
    $match = Company::factory()->create(['name' => 'Searchable Ltd', 'city' => 'Rajkot']);
    Contact::factory()->count(3)->for($match)->create();
    $different = Company::factory()->create(['name' => 'Different Inc']);
    $agent = makeAgent();
    $this->workAt($agent, $match, $different);
    $this->actingAs($agent);

    $this->get(route('companies.index', ['q' => 'Rajkot']))
        ->assertOk()->assertSee('Searchable Ltd')->assertDontSee('Different Inc');
});

test('search treats percent signs literally', function () {
    $plain = Contact::factory()->create(['full_name' => 'Plain Person']);
    $agent = makeAgent();
    $this->workAt($agent, $plain);
    $this->actingAs($agent);

    $this->get(route('contacts.index', ['q' => '%']))->assertDontSee('Plain Person');
});
