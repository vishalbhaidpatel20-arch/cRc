<?php

use App\Http\Controllers\SetupController;
use App\Http\Middleware\InitializeTenancyForRegisteredDomain;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantAccountProvisioner;
use App\Support\DeskPage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Events\TenantCreated;
use Tests\VueRenderer;

test('guests are sent to login', function () {
    $this->get(route('admin.tenants.index'))->assertRedirect(route('login'));
});

test('only active admins can manage tenants', function () {
    $agent = User::factory()->agent()->create();

    $this->actingAs($agent)
        ->get(route('admin.tenants.index'))
        ->assertForbidden();
});

test('an admin can provision a tenant and domain', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $accounts = Mockery::mock(TenantAccountProvisioner::class);
    $accounts->shouldReceive('createPrimaryAdmin')
        ->once()
        ->withArgs(fn (Tenant $tenant, string $name, string $email, string $password) => $name === 'Alex Owner'
            && $email === 'alex@example.com'
            && $password === 'SecurePass123!');
    $this->app->instance(TenantAccountProvisioner::class, $accounts);

    $this->actingAs($admin)
        ->post(route('admin.tenants.store'), [
            'name' => 'Acme Traders',
            'subdomain' => 'Acme-Traders',
            'plan' => 'complete',
            'owner_name' => 'Alex Owner',
            'owner_email' => 'alex@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])
        ->assertRedirect(route('admin.tenants.index'))
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'alex@example.com'))
        ->assertSessionMissing('tenant_credentials');

    $tenant = Tenant::query()->where('name', 'Acme Traders')->firstOrFail();

    expect($tenant->status)->toBe(Tenant::STATUS_ACTIVE)
        ->and($tenant->plan)->toBe('complete');

    $this->assertDatabaseHas('domains', [
        'tenant_id' => $tenant->id,
        'domain' => 'acme-traders.localhost',
    ]);
});

test('tenant subdomains are unique and use the central domain', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();

    $tenant = Tenant::create([
        'name' => 'Existing Tenant',
        'status' => Tenant::STATUS_ACTIVE,
    ]);
    $tenant->createDomain('existing.localhost');

    $this->actingAs($admin)
        ->from(route('admin.tenants.index'))
        ->post(route('admin.tenants.store'), [
            'name' => 'Duplicate Tenant',
            'subdomain' => 'existing',
            'plan' => 'support',
            'owner_name' => 'Alex Owner',
            'owner_email' => 'alex@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])
        ->assertRedirect(route('admin.tenants.index'))
        ->assertSessionHasErrors('subdomain');

    expect(Domain::query()->where('domain', 'existing.localhost')->count())->toBe(1);
});

test('a full tenant domain is normalized before it is saved', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $accounts = Mockery::mock(TenantAccountProvisioner::class);
    $accounts->shouldReceive('createPrimaryAdmin')->once();
    $this->app->instance(TenantAccountProvisioner::class, $accounts);

    $this->actingAs($admin)
        ->post(route('admin.tenants.store'), [
            'name' => 'Zoho',
            'subdomain' => 'zoho.localhost',
            'plan' => 'complete',
            'owner_name' => 'Zoho Owner',
            'owner_email' => 'owner@zoho.test',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])
        ->assertRedirect(route('admin.tenants.index'));

    $this->assertDatabaseHas('domains', ['domain' => 'zoho.localhost']);
});

test('tenant passwords must match before a tenant is created', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.tenants.create'))
        ->post(route('admin.tenants.store'), [
            'name' => 'Mismatch Tenant',
            'subdomain' => 'mismatch',
            'plan' => 'complete',
            'owner_name' => 'Alex Owner',
            'owner_email' => 'alex@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'DifferentPass123!',
        ])
        ->assertRedirect(route('admin.tenants.create'))
        ->assertSessionHasErrors('password');

    expect(Tenant::query()->where('name', 'Mismatch Tenant')->exists())->toBeFalse();
});

test('tenant creation form asks for a password and confirmation', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.tenants.create'))
        ->assertOk()
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false);
});

test('tenant plans enforce module access', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create([
        'name' => 'CRM-only tenant',
        'status' => Tenant::STATUS_ACTIVE,
        'plan' => 'crm',
    ]);
    $tenant->createDomain('crm-only.localhost');

    $this->get('http://crm-only.localhost/tickets')->assertNotFound();

    tenancy()->end();

    try {
        $this->get('http://crm-only.localhost/crm/leads')->assertRedirect();
    } finally {
        tenancy()->end();
    }

    try {
        $this->get('http://crm-only.localhost/search?module=support')->assertNotFound();
    } finally {
        tenancy()->end();
    }

    try {
        $this->get('http://crm-only.localhost/search?module=crm')->assertRedirect();
    } finally {
        tenancy()->end();
    }

    try {
        $this->get('http://crm-only.localhost/setup')->assertRedirect();
    } finally {
        tenancy()->end();
    }
});

test('tenants without a configured plan keep both modules available', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create([
        'name' => 'Legacy tenant',
        'status' => Tenant::STATUS_ACTIVE,
    ]);
    $tenant->createDomain('legacy.localhost');

    try {
        $this->get('http://legacy.localhost/crm/leads')->assertRedirect();
    } finally {
        tenancy()->end();
    }
});

test('tenant sidebar only displays modules included in its plan', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $tenant = Tenant::create([
        'name' => 'CRM-only tenant',
        'status' => Tenant::STATUS_ACTIVE,
        'plan' => 'crm',
    ]);

    $this->actingAs($admin);
    tenancy()->initialize($tenant);

    try {
        $sidebar = VueRenderer::partial('Sidebar', DeskPage::data('partials.sidebar', []));

        expect($sidebar)
            ->toContain('CRM Desk')
            ->toContain('Users')
            ->not->toContain('>Support Desk</span>');
        expect($admin->homeRoute())->toBe('crm.dashboard');
    } finally {
        tenancy()->end();
    }
});

test('users show the current tenant company name instead of the platform company name', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $tenant = Tenant::create([
        'name' => 'Hello',
        'status' => Tenant::STATUS_ACTIVE,
        'plan' => 'complete',
    ]);

    tenancy()->initialize($tenant);

    try {
        expect($admin->companyName())->toBe('Hello');
    } finally {
        tenancy()->end();
    }
});

test('tenant setup only shows settings relevant to its modules', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $tenant = Tenant::create([
        'name' => 'Support tenant',
        'status' => Tenant::STATUS_ACTIVE,
        'plan' => 'support',
    ]);

    tenancy()->initialize($tenant);

    try {
        $request = Request::create('/setup');
        $request->setUserResolver(fn () => $admin);
        $groups = app(SetupController::class)($request)->toResponse($request)->original->getData()['context']['groups'];
        $groupTitles = collect($groups)->pluck('title')->all();
        $itemLabels = collect($groups)->flatMap(fn (array $group) => collect($group['items'])->pluck('label'))->all();

        expect($groupTitles)->toBe(['General', 'Customization', 'Data Administration', 'Reports'])
            ->and($itemLabels)->toContain('Users')
            ->and($itemLabels)->toContain('Import')
            ->and($itemLabels)->not->toContain('Tenants')
            ->and($itemLabels)->not->toContain('Data Backup');
    } finally {
        tenancy()->end();
    }
});

test('tenant requests use the shared application asset paths', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create([
        'name' => 'Asset paths tenant',
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    tenancy()->initialize($tenant);

    try {
        expect(parse_url(asset('css/app.css'), PHP_URL_PATH))->toBe('/css/app.css');
    } finally {
        tenancy()->end();
    }
});

test('database seeding is blocked outside a tenant context', function () {
    expect(fn () => app(DatabaseSeeder::class)->run())
        ->toThrow(LogicException::class, 'Run tenant demo data with tenants:seed.');
});

test('platform monitoring and backup tools are denied in tenant context', function () {
    Event::fake([TenantCreated::class]);
    $centralAdmin = User::factory()->admin()->create();
    $tenantAdmin = new User;
    $tenantAdmin->role = User::ROLE_ADMIN;
    $tenantAdmin->is_active = true;
    $tenant = Tenant::create([
        'name' => 'Tenant for isolation',
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    expect(Gate::forUser($centralAdmin)->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::forUser($centralAdmin)->allows('viewDbBackup'))->toBeTrue();

    tenancy()->initialize($tenant);

    try {
        expect(Gate::forUser($tenantAdmin)->allows('viewHorizon'))->toBeFalse()
            ->and(Gate::forUser($tenantAdmin)->allows('viewDbBackup'))->toBeFalse();
    } finally {
        tenancy()->end();
    }
});

test('database-backed operational stores use the central connection', function () {
    $centralConnection = config('tenancy.database.central_connection');

    expect(config('queue.connections.database.connection'))->toBe($centralConnection)
        ->and(config('queue.batching.database'))->toBe($centralConnection)
        ->and(config('queue.failed.database'))->toBe($centralConnection)
        ->and(config('cache.stores.database.connection'))->toBe($centralConnection)
        ->and(config('cache.stores.database.lock_connection'))->toBe($centralConnection)
        ->and(config('session.connection'))->toBe($centralConnection);
});

test('an admin can attach a domain to an existing tenant', function () {
    Event::fake([TenantCreated::class]);
    $admin = User::factory()->admin()->create();
    $tenant = Tenant::create([
        'name' => 'Zoho',
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.tenants.domain.edit', $tenant))
        ->assertOk()
        ->assertSee('Configure domain for Zoho');

    $this->actingAs($admin)
        ->put(route('admin.tenants.domain.update', $tenant), ['subdomain' => 'zoho.localhost'])
        ->assertRedirect(route('admin.tenants.index'));

    $this->assertDatabaseHas('domains', [
        'tenant_id' => $tenant->id,
        'domain' => 'zoho.localhost',
    ]);
});

test('only central admins can configure tenant domains', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create([
        'name' => 'Tenant without access',
        'status' => Tenant::STATUS_ACTIVE,
    ]);

    $this->get(route('admin.tenants.domain.edit', $tenant))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->agent()->create())
        ->get(route('admin.tenants.domain.edit', $tenant))
        ->assertForbidden();
});

test('a registered tenant domain initializes its database context', function () {
    Event::fake([TenantCreated::class]);
    $tenant = Tenant::create([
        'name' => 'Domain routing tenant',
        'status' => Tenant::STATUS_ACTIVE,
    ]);
    $tenant->createDomain('routing.localhost');
    $request = Request::create('http://routing.localhost/');
    $middleware = app(InitializeTenancyForRegisteredDomain::class);

    try {
        $response = $middleware->handle($request, fn () => response(tenant('id')));

        expect($response->getContent())->toBe((string) $tenant->id)
            ->and(tenancy()->initialized)->toBeTrue();
    } finally {
        tenancy()->end();
    }
});
