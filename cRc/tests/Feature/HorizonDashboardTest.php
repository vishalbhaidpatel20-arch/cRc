<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('gate allows only active admins', function () {
    expect(Gate::forUser(User::factory()->admin()->create())->allows('viewHorizon'))->toBeTrue();
    expect(Gate::forUser(User::factory()->agent()->create())->allows('viewHorizon'))->toBeFalse();
    expect(Gate::forUser(User::factory()->admin()->create(['is_active' => false]))->allows('viewHorizon'))->toBeFalse();
    expect(Gate::allows('viewHorizon'))->toBeFalse();
});

test('dashboard is closed to guests and agents and open to admins', function () {
    $this->get('/horizon')->assertForbidden();

    $this->actingAs(User::factory()->agent()->create())->get('/horizon')->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->actingAs(User::factory()->admin()->create())->get('/horizon')->assertOk();
});
