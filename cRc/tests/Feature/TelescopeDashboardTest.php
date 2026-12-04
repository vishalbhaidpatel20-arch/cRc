<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\TelescopeServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Telescope (/telescope) is a dev-only debugging dashboard: AppServiceProvider loads it only in the local environment,
 * and even there only active admins may open it.
 */
class TelescopeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_telescope_is_not_loaded_outside_the_local_environment(): void
    {
        $this->assertFalse($this->app->providerIsLoaded(TelescopeServiceProvider::class));
        $this->assertFalse(Gate::has('viewTelescope'));
        $this->get('/telescope')->assertNotFound();
    }

    public function test_only_active_admins_may_open_telescope(): void
    {
        config(['telescope.enabled' => true]);   // phpunit.xml turns recording off for the rest of the suite
        $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
        $this->app->register(TelescopeServiceProvider::class);

        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('viewTelescope'));
        $this->assertFalse(Gate::forUser(User::factory()->agent()->create())->allows('viewTelescope'));
        $this->assertFalse(Gate::forUser(User::factory()->admin()->create(['is_active' => false]))->allows('viewTelescope'));

        $this->get('/telescope')->assertForbidden();
        $this->actingAs(User::factory()->agent()->create())->get('/telescope')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/telescope')->assertOk();
    }
}
