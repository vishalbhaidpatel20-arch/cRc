<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Support\UserTime;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Event;
use Stancl\Tenancy\Events\TenantCreated;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->renderVue = false;
    $this->withoutExceptionHandling();
});

test('public pages mount without signed-in navigation', function () {
    $this->get('/')->assertOk()->assertViewHas('page.component', 'Landing')->assertViewHas('page.props.shell', null);
    $this->get('/login')->assertOk()->assertViewHas('page.component', 'Auth/Login');
});

test('the initial document passes page data to Vue without interpreting markup in a field', function () {
    $name = 'Example </script><b>Company</b>';
    Company::factory()->create(['name' => $name]);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('companies.index'))
        ->assertOk()->assertDontSee($name, false)->assertSee('<div id="app"></div>', false);
    preg_match('~<script data-page="app" type="application/json">(.*?)</script>~s', $response->getContent(), $matches);
    $page = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    expect($page['component'])->toBe('Companies/Index')
        ->and($page['props']['model']['companiesRows'][0]['name'])->toBe($name);
});

test('admin screens return their Vue pages and only display fields', function () {
    $agent = User::factory()->agent()->create();
    $company = Company::factory()->create();
    $contact = Contact::factory()->create(['company_id' => $company->company_id]);
    $ticket = Ticket::factory()->assignedTo($agent)->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id]);
    $this->actingAs(User::factory()->admin()->create());

    $pages = [
        '/admin' => 'Admin/Dashboard', '/admin/progress' => 'Admin/Progress',
        '/admin/users' => 'Admin/Users/Index', '/admin/users/create' => 'Admin/Users/Create',
        route('admin.users.show', $agent) => 'Admin/Users/Show',
        '/admin/modules' => 'Admin/Modules/Index', '/admin/profile-requests' => 'Admin/ProfileRequests',
        '/companies' => 'Companies/Index', '/companies/create' => 'Companies/Form',
        route('companies.show', $company) => 'Companies/Show',
        '/contacts' => 'Contacts/Index', '/contacts/create' => 'Contacts/Form',
        route('contacts.show', $contact) => 'Contacts/Show',
        '/tickets' => 'Tickets/Index', '/tickets/create' => 'Tickets/Form',
        route('tickets.show', $ticket) => 'Tickets/Show',
        '/templates' => 'Templates/Index', '/templates/create' => 'Templates/Form',
        '/interactions' => 'Interactions/Index', '/calendar' => 'Calendar/Index',
        '/notifications' => 'Notifications/Index', '/account' => 'Account/Show',
        '/setup' => 'Setup/Index', '/search?q=test' => 'Search/Index',
    ];
    foreach ($pages as $url => $component) {
        $this->get($url)->assertOk()->assertViewHas('page.component', $component)
            ->assertViewHas('page.props.shell.sidebar')->assertDontSee('password_hash');
    }

    $this->actingAs($agent)->get('/agent')->assertOk()->assertViewHas('page.component', 'Agent/Dashboard');
});

test('CRM lists and detail pages share the Vue layout with the CRM theme', function () {
    $activity = CrmActivity::factory()->planned('task')->create();
    $this->actingAs(User::factory()->admin()->create());
    foreach (['accounts' => CrmAccount::class, 'contacts' => CrmContact::class, 'leads' => CrmLead::class,
        'deals' => CrmDeal::class, 'campaigns' => CrmCampaign::class] as $slug => $class) {
        $record = $class::factory()->create();
        foreach (['index', 'show', 'create', 'edit'] as $action) {
            $url = route("crm.$slug.$action", in_array($action, ['index', 'create']) ? [] : $record);
            $this->get($url)->assertOk()->assertViewHas('page.props.shell.module', 'crm');
        }
    }
    foreach (['/crm', '/crm/calendar', '/crm/reports/owners', '/crm/tasks', '/crm/meetings', '/crm/calls',
        '/crm/notifications', '/crm/deals/board', route('crm.activities.show', $activity)] as $url) {
        $this->get($url)->assertOk()->assertViewHas('page.props.shell.module', 'crm');
    }
});

test('central administrators can open tenant list, creation and domain screens', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create(['name' => 'Vue tenant', 'status' => Tenant::STATUS_ACTIVE, 'plan' => 'complete']);
    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.tenants.index'))->assertOk()->assertViewHas('page.component', 'Admin/Tenants/Index');
    $this->get(route('admin.tenants.create'))->assertOk()->assertViewHas('page.component', 'Admin/Tenants/Create');
    $this->get(route('admin.tenants.domain.edit', $tenant))->assertOk()->assertViewHas('page.component', 'Admin/Tenants/Domain');
});

test('Vue search and notification previews return structured data', function () {
    $this->actingAs(User::factory()->admin()->create());
    Company::factory()->create(['name' => 'Search Fixture']);
    $this->getJson('/search?q=Fixture&preview=1')->assertOk()->assertJsonStructure(['groupsRows']);
    $this->getJson('/notifications/feed')->assertOk()
        ->assertJsonStructure(['unread', 'items' => ['itemsRows']])->assertJsonMissingPath('html');
    $this->get('/account', ['X-Desk-Profile' => '1'])->assertOk()
        ->assertJsonStructure(['fields', 'full_name'])->assertDontSee('password_hash');
});

test('Chrome mounts the company grid, opens the Vue form and navigates between desks', function () {
    $browser = getenv('CHROME_BIN') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
    if (! is_file($browser)) {
        $this->markTestSkipped('Set CHROME_BIN to a Chromium executable.');
    }
    // Serve the compiled assets from the fixture server even when the developer has Vite running.
    app(Vite::class)->useHotFile(storage_path('framework/testing/vue-browser.hot'));
    $company = Company::factory()->create(['name' => 'Browser Fixture']);
    $contact = Contact::factory()->create(['company_id' => $company->company_id]);
    Ticket::factory()->count(24)->create(['contact_id' => $contact->contact_id]);
    Company::factory()->count(4)->sequence(fn ($sequence) => ['name' => 'Archive '.$sequence->index])->create();
    foreach (range(1, 6) as $number) {
        Company::factory()->create(['name' => "Paging Fixture $number"]);
    }
    User::factory()->agent()->create();
    $this->actingAs(User::factory()->admin()->create());
    $lead = CrmLead::factory()->create();
    $activity = CrmActivity::factory()->planned('task')->create();
    $response = $this->get('/companies')->assertOk();
    $version = $response->viewData('page')['version'];
    $fixtures = ['origin' => url('/'), 'html' => $response->getContent()];
    foreach (['/admin/progress', '/admin/progress?date='.now(UserTime::zone())->subDay()->toDateString(), '/crm/leads', '/companies', '/tickets',
        '/crm/tasks', '/crm/meetings', '/crm/calls', '/crm/leads/'.$lead->crm_lead_id, '/crm/activities/'.$activity->crm_activity_id] as $url) {
        $fixtures[$url] = $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
            ->assertOk()->assertHeader('X-Inertia', 'true')->json();
    }
    $process = new Process(['node', base_path('tests/Browser/vue-pages.mjs'), $browser], base_path());
    $process->setInput(json_encode($fixtures, JSON_THROW_ON_ERROR));
    $process->run();
    $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
});
