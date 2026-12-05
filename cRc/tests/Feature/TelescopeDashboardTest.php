<?php

use App\Models\User;
use App\Providers\TelescopeServiceProvider;
use Illuminate\Support\Facades\Gate;

test('telescope is not loaded outside the local environment', function () {
    expect($this->app->providerIsLoaded(TelescopeServiceProvider::class))->toBeFalse();
    expect(Gate::has('viewTelescope'))->toBeFalse();
    $this->get('/telescope')->assertNotFound();
});

test('only active admins may open telescope', function () {
    config(['telescope.enabled' => true]);
    // phpunit.xml turns recording off for the rest of the suite
    $this->app->register(Laravel\Telescope\TelescopeServiceProvider::class);
    $this->app->register(TelescopeServiceProvider::class);

    expect(Gate::forUser(User::factory()->admin()->create())->allows('viewTelescope'))->toBeTrue();
    expect(Gate::forUser(User::factory()->agent()->create())->allows('viewTelescope'))->toBeFalse();
    expect(Gate::forUser(User::factory()->admin()->create(['is_active' => false]))->allows('viewTelescope'))->toBeFalse();

    $this->get('/telescope')->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get('/telescope')->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get('/telescope')->assertOk();
});
