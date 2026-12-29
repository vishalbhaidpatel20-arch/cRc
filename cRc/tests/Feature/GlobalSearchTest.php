<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\VueRenderer;

test('the header search follows the module of the page', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.dashboard'))->assertOk()
        ->assertSee('id="global-search"', false)
        ->assertSee('<input type="hidden" name="module" value="support">', false)
        ->assertSee('placeholder="Search Support Desk…"', false);

    $this->get(route('crm.dashboard'))->assertOk()
        ->assertSee('<form id="global-search" class="gsearch" method="GET"', false)
        ->assertSee('<input type="hidden" name="module" value="crm">', false)
        ->assertSee('placeholder="Search CRM Desk…"', false);

    $this->get(route('search', ['module' => 'crm', 'q' => 'lead']))->assertOk()   // the results page keeps its module
        ->assertSee('<input type="hidden" name="module" value="crm">', false);
});

test('support search finds tickets companies contacts and users for admins', function () {
    $company = Company::factory()->create(['name' => 'Zephyr Mills']);
    $contact = Contact::factory()->for($company)->create(['full_name' => 'Zephyr Contact']);
    $ticket = Ticket::factory()->create(['contact_id' => $contact->contact_id, 'company_id' => $company->company_id, 'title' => 'Zephyr login fails']);
    User::factory()->agent()->create(['full_name' => 'Zephyr Agent']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('search', ['q' => 'zephyr', 'module' => 'support', 'preview' => 1]))->assertOk()
        // all four start with "zephyr": on a tie people come first, then companies, then tickets
        ->assertSeeTextInOrder(['Users', 'Zephyr Agent', 'Contacts', 'Zephyr Contact', 'Companies', 'Zephyr Mills', 'Tickets', $ticket->ticket_no]);
});

test('agents only find what they may open', function () {
    $agent = User::factory()->agent()->create();
    $mine = Ticket::factory()->assignedTo($agent)->create(['title' => 'Quasar mine']);
    $other = Ticket::factory()->create(['title' => 'Quasar not mine']);
    Company::whereKey($other->company_id)->update(['name' => 'Quasar Hidden Co']);
    User::factory()->agent()->create(['full_name' => 'Quasar Colleague']);

    $this->actingAs($agent)->get(route('search', ['q' => 'quasar']))->assertOk()
        ->assertSeeText('Quasar mine')->assertDontSeeText('Quasar not mine')->assertDontSeeText('Quasar Hidden Co')
        ->assertDontSeeText('Quasar Colleague');
    // no Users group for agents
});

test('crm search looks only in the crm desk', function () {
    $company = Company::factory()->create(['name' => 'Example Foods Support Copy']);
    CrmLead::factory()->create(['name' => 'Purchasing contact', 'company_name' => 'Example Foods']);
    CrmDeal::factory()->create(['name' => 'Example Foods renewal']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('search', ['q' => 'example foods', 'module' => 'crm']))->assertOk()
        ->assertSeeText('Search CRM Desk')->assertSeeText('Purchasing contact')->assertSeeText('Example Foods renewal')
        ->assertDontSeeText($company->name);

    $this->get(route('search', ['q' => 'example foods', 'module' => 'support']))->assertOk()
        ->assertSeeText($company->name)->assertDontSeeText('Purchasing contact');
});

test('the preview is only the dropdown list', function () {
    $this->actingAs(User::factory()->admin()->create());

    $preview = function ($q, $module = 'support') {
        $data = $this->getJson(route('search', compact('q', 'module') + ['preview' => 1]))->assertOk()->json();

        return VueRenderer::partial('Search/Results', $data);
    };
    CrmLead::factory()->create(['name' => 'Demo enquiry']);
    expect($preview('demo', 'crm'))->not->toContain('<html')->toContain('class="gs-results"', 'See all results in CRM Desk');
    expect($preview('x'))->toContain('Type at least 2 letters');
    expect($preview('nothing-like-this'))->toContain('Nothing in Support Desk matches');
});

test('names that start with the text come first like autocomplete', function () {
    Ticket::factory()->create(['title' => 'Need help with a report']);
    // also starts with "nee"
    Ticket::factory()->create(['title' => 'Login fails', 'description' => 'They need a new password']);
    User::factory()->agent()->create(['full_name' => 'Neel Trivedi']);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('search', ['q' => 'nee', 'preview' => 1]))->assertOk();
    $html = VueRenderer::partial('Search/Results', $response->json());
    TestResponse::fromBaseResponse(response($html))->assertSeeTextInOrder(['Users', 'Neel Trivedi', 'Tickets', 'Need help with a report'])
        ->assertSee('<mark>Nee</mark>l Trivedi', false);
    // the typed part is highlighted
});
