<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\Ticket;
use App\Models\User;

test('the layout loads the partial refresh script and it exists', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('companies.index'))
        ->assertOk()->assertSee('js/partial.js', false);

    expect(public_path('js/partial.js'))->toBeFile();
});

test('logout and login forms opt out of partial refresh', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('companies.index'))
        ->assertSee('action="'.route('logout').'" class="who" data-no-ajax', false);

    auth()->logout();
    $this->get('/login')->assertOk()->assertSee('data-no-ajax', false);
});

test('list pages expose a results area and a flash area', function () {
    $admin = User::factory()->admin()->create();

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'admin.users.index', 'templates.index',
        'admin.modules.index', 'interactions.index'] as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk()
            ->assertSee('data-region="results"', false, "$route has no results area");
    }

    $this->actingAs($admin)->get(route('companies.index'))->assertSee('data-region="flash"', false);
});

test('the admin dashboard refreshes its three blocks separately', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()
        ->assertSee('data-region="cards"', false)
        ->assertSee('data-region="queue"', false)
        ->assertSee('data-region="workload"', false);
});

test('the flash message arrives inside the flash area', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->withSession(['status' => 'Saved it.'])->get(route('companies.index'))
        ->assertSee('<div data-region="flash"><div class="flash">Saved it.</div></div>', false);
});

test('a failed popup submit comes back marked open with its errors', function () {
    $admin = User::factory()->admin()->create();

    // fetch() follows the redirect-back, so the page it receives is the list with the errors and old input.
    $this->actingAs($admin)->from(route('companies.index'))->followingRedirects()
        ->post(route('companies.store'), ['_modal' => 'company', 'name' => ''])
        ->assertOk()
        ->assertSee('<dialog id="company-modal"', false)
        ->assertSee('data-open', false)
        ->assertSee('The name field is required.');
});

test('the popup is not marked open on a normal visit', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get(route('companies.index'))->getContent();

    expect($html)->toMatch('/<dialog id="company-modal"(?![^>]*data-open)[^>]*>/');
});

test('new query string marks the create popup open', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('companies.index', ['new' => 1]))
        ->assertSee('data-open', false);
});

test('the contact page keeps the log area even when the contact is inactive', function () {
    $admin = User::factory()->admin()->create();
    $company = Company::factory()->create();
    $contact = Contact::factory()->create(['company_id' => $company->company_id, 'is_active' => 0]);

    $this->actingAs($admin)->get(route('contacts.show', $contact))->assertOk()
        ->assertSee('data-region="contact-side"', false)
        ->assertSee('data-region="log"', false)
        ->assertSee('data-region="conversations"', false);
});

test('list tables are marked for the data grid and keep their plain table', function () {
    $admin = User::factory()->admin()->create();
    Company::factory()->create();

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'admin.users.index', 'templates.index', 'interactions.index'] as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk()
            ->assertSee('<table class="list" data-grid>', false, "$route table is not marked for the grid");
    }
});

test('the grid sources exist', function () {
    expect(resource_path('js/grid.jsx'))->toBeFile();
    $this->assertStringContainsString('table[data-grid]', file_get_contents(resource_path('js/app.js')));
    $this->assertStringContainsString('partial:updated', file_get_contents(public_path('js/partial.js')));
});

test('filter bars have no search button outside noscript and a search box width', function () {
    $admin = User::factory()->admin()->create();

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'interactions.index', 'templates.index', 'admin.users.index'] as $route) {
        $html = $this->actingAs($admin)->get(route($route))->getContent();
        $withoutNoscript = preg_replace('#<noscript>.*?</noscript>#s', '', $html);

        $this->assertStringNotContainsString('>Search</button>', $withoutNoscript, "$route still has a Search button");
        $this->assertStringNotContainsString('>Filter</button>', $withoutNoscript, "$route still has a Filter button");
        $this->assertStringContainsString('<noscript><button class="btn" type="submit">', $html, "$route has no no-JavaScript fallback");
    }

    $this->assertStringContainsString('.filters input[name=q]{width:250px}', $this->actingAs($admin)->get(route('companies.index'))->getContent());
    $this->assertStringContainsString('autoSubmit', file_get_contents(public_path('js/partial.js')));
});

test('users and templates lists are paginated', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(22)->create(['full_name' => 'Zed Agent']);
    MessageTemplate::factory()->count(22)->create();

    $users = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    expect(substr_count($users->getContent(), '<tr  id="user-') + substr_count($users->getContent(), '<tr class="" id="user-'))->toBe(20);
    $users->assertSee('Page 1 of 2');
    $this->get(route('admin.users.index', ['page' => 2]))->assertSee('Page 2 of 2');

    $this->get(route('templates.index'))->assertSee('Page 1 of 2');
    $this->get(route('templates.index', ['page' => 2]))->assertSee('Page 2 of 2');
});

test('a new agent on a later page is shown after create', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(22)->create(['full_name' => 'Aaa Agent']);

    // "Zzz" sorts last, so it lands on page 2 and the redirect goes there.
    $this->actingAs($admin)->post(route('admin.users.store'), [
        'full_name' => 'Zzz New Agent', 'email' => 'zzz@example.test', 'password' => 'Secret-pass-123',
        'password_confirmation' => 'Secret-pass-123', 'all_companies' => 1,
    ])->assertRedirect(route('admin.users.index', ['page' => 2]));
});

test('the grid pages on screen and the server bar is only a fallback', function () {
    $admin = User::factory()->admin()->create();
    Company::factory()->count(3)->create();

    // One page of rows: the data grid shows its own pager, so no server bar.
    $this->actingAs($admin)->get(route('companies.index'))->assertOk()->assertDontSee('class="pager"', false);

    // More rows than the server sends per page: the fallback bar appears.
    config(['crc.per_page' => 2]);
    $this->get(route('companies.index'))->assertSee('class="pager"', false)->assertSee('Page 1 of 2')
        ->assertSee('Showing 1&ndash;2 of 3', false);

    $grid = file_get_contents(resource_path('js/grid.jsx'));
    $this->assertStringContainsString('pagination={true}', $grid);
    $this->assertStringContainsString('paginationPageSize={pageSize}', $grid);
    $this->assertStringContainsString('paginationPageSizeSelector={window.crcPageSizes}', $grid);
    $this->assertStringContainsString('var SIZES = [6, 10, 20];', file_get_contents(public_path('js/grid-size.js')));
    expect((int) (require config_path('crc.php'))['per_page'])->toBe(200);
});

test('only one table list pages ask for no footer', function () {
    $admin = User::factory()->admin()->create();
    $marker = '<div hidden data-no-footer></div>';

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'interactions.index', 'templates.index', 'notifications.index', 'admin.modules.index'] as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk()->assertSee($marker, false);
    }
    foreach (['admin.dashboard', 'admin.users.index', 'calendar.index'] as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk()->assertDontSee($marker, false)->assertSee('js/footer.js', false);
    }
});

test('every page has the footer', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('companies.index'))
        ->assertSee('<footer class="site">', false)->assertSee('Every client, ticket and conversation in one place.');

    auth()->logout();
    $this->get('/login')->assertSee('<footer class="site">', false);
});

test('a placeholder holds each grid place so the raw table never flashes', function () {
    $admin = User::factory()->admin()->create();
    Company::factory()->count(3)->create();

    // With rows: placeholder (with the row count) directly before the table, which CSS hides when JavaScript is on.
    $html = $this->actingAs($admin)->get(route('companies.index'))->assertOk()->getContent();
    expect($html)->toMatch('/<div class="grid-skeleton" data-total="3"[^>]*>.*?<table class="list" data-grid>/s');
    $this->assertStringContainsString('html.js .grid-skeleton ~ table[data-grid]{display:none}', $html);
    $this->assertStringContainsString('html:not(.js) .grid-skeleton{display:none}', $html);
    $this->assertStringContainsString('main:has(.grid-skeleton:not([data-page-size]))', $html);

    // same page width while the placeholder is measured
    // Empty list: no placeholder, so the "No ... found" table stays visible.
    $empty = $this->get(route('companies.index', ['q' => 'no-such-company-xyz']))->getContent();
    $this->assertStringNotContainsString('class="grid-skeleton"', $empty);
    $this->assertStringContainsString('No companies found.', $empty);
});

test('grid pages load the size script first and request the grid code from the head', function () {
    $admin = User::factory()->admin()->create();

    expect(public_path('js/grid-size.js'))->toBeFile();
    $this->assertStringContainsString('window.crcGridLayout', file_get_contents(public_path('js/grid-size.js')));
    $this->assertStringContainsString('window.crcGridLayout', file_get_contents(resource_path('js/grid.jsx')));

    if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot'))) {
        $this->markTestSkipped('The front-end build is not present, so no assets are emitted.');
    }

    foreach (['companies.index', 'contacts.index', 'tickets.index', 'interactions.index', 'templates.index', 'admin.users.index'] as $route) {
        $html = $this->actingAs($admin)->get(route($route))->getContent();
        $head = substr($html, 0, strpos($html, '</head>'));

        $this->assertStringContainsString('js/grid-size.js', $head, "$route: size script is not in the head");
        expect($head)->toMatch('#build/assets/grid-[\w-]+\.js|resources/js/grid\.jsx#', "$route: grid code is not requested from the head");
    }

    // A page without a grid (the login page) does not pay for the 1.3 MB grid chunk.
    auth()->logout();
    $head = substr($c = $this->get('/login')->getContent(), 0, strpos($c, '</head>'));
    $this->assertDoesNotMatchRegularExpression('#build/assets/grid-[\w-]+\.js|resources/js/grid\.jsx#', $head);
});

test('every data table in the app is a grid with a placeholder', function () {
    $admin = User::factory()->admin()->create();
    $company = Company::factory()->create();
    Contact::factory()->count(2)->create(['company_id' => $company->company_id]);
    ProductModule::create(['name' => 'Billing']);

    // Company page: all its contacts in a full-size grid (no small fixed page size).
    $html = $this->actingAs($admin)->get(route('companies.show', $company))->assertOk()->getContent();
    expect($html)->toMatch('/<div class="grid-skeleton" data-total="2"[^>]*>.*?<table class="list" data-grid>/s');

    // Only the tickets grid below the contacts is embedded (5 rows per page); the contacts grid has no page size.
    expect(substr_count($html, '<table class="list" data-grid data-page-size="5">'))->toBe(1);
    expect(substr_count($html, 'data-page-size="'))->toBe(1);

    // no tickets here, so no placeholder (the layout CSS only mentions the name)
    // Modules: inputs belong to their row's form through the form attribute (a grid cell cannot hold a spanning form).
    $modules = $this->get(route('admin.modules.index'))->assertOk()->getContent();
    $this->assertStringContainsString('<table class="list" data-grid>', $modules);
    expect($modules)->toMatch('/<input form="module-form-\d+" name="name"/');
    expect($modules)->toMatch('/<form id="module-form-\d+" method="POST"/');

    // Dashboard cards are small embedded grids: fixed rows per page, headers, and they do not widen a page on their own.
    $ticket = Ticket::factory()->create(['assigned_to' => null, 'status' => 'open']);
    $dash = $this->get(route('admin.dashboard'))->assertOk()->getContent();
    $this->assertStringContainsString('<table class="list" data-grid data-page-size="5">', $dash);
    $this->assertStringContainsString('<th>Ticket</th>', $dash);
});

test('the users list has a search bar that filters by name email phone or role', function () {
    $admin = User::factory()->admin()->create(['full_name' => 'Boss Person']);
    User::factory()->create(['full_name' => 'Zelda Finder', 'email' => 'zelda@find.example', 'phone' => '9111100000']);
    User::factory()->create(['full_name' => 'Other Agent', 'email' => 'other@find.example', 'phone' => '9222200000']);

    $page = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    $page->assertSee('name="q"', false)->assertSee('placeholder="Search"', false);

    $this->get(route('admin.users.index', ['q' => 'zelda']))->assertSee('Zelda Finder')->assertDontSee('Other Agent');
    $this->get(route('admin.users.index', ['q' => 'other@find']))->assertSee('Other Agent')->assertDontSee('Zelda Finder');
    $this->get(route('admin.users.index', ['q' => '91111']))->assertSee('Zelda Finder')->assertDontSee('Other Agent');
    $this->get(route('admin.users.index', ['q' => 'admin']))->assertSee('Boss Person')->assertDontSee('Zelda Finder');
    $this->get(route('admin.users.index', ['q' => 'nobody-matches-this']))->assertSee('No users found.');

    // The search term survives into the box and into the pager links.
    $this->get(route('admin.users.index', ['q' => 'zelda']))->assertSee('value="zelda"', false);
});

test('the ticket details are a grid with every field', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create(['full_name' => 'Divya Menon']);
    $ticket = Ticket::factory()->assignedTo($agent)->create(['due_at' => now()->subDay()]);

    $html = $this->actingAs($admin)->get(route('tickets.show', $ticket))->assertOk()->getContent();

    // A placeholder holds the details grid's place, then the seven field rows follow a Detail/Value header.
    expect($html)->toMatch('/<div class="grid-skeleton" data-total="7"\s+data-page-size="7"[^>]*>.*?<table class="list" data-grid data-page-size="7">\s*<tr><th data-nosort>Detail<\/th>/s');
    foreach (['detail-company' => 'Company', 'detail-contact' => 'Raised by', 'detail-phone' => 'Phone', 'detail-email' => 'Email', 'detail-assignee' => 'Assigned to', 'detail-due' => 'Due', 'detail-created' => 'Created'] as $id => $label) {
        expect($html)->toMatch('/<tr id="'.$id.'"><td class="muted">'.$label.'<\/td>/');
    }
    $this->assertStringContainsString('Divya Menon', $html);
    $this->assertStringContainsString('<span class="overdue">', $html, 'an overdue due date keeps its red styling inside the grid cell');
    $this->assertStringContainsString(route('contacts.show', $ticket->contact), $html);
});
