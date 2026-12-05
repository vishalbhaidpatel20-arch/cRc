<?php

use App\Models\Ticket;
use App\Models\User;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->policy = new TicketPolicy;
    $this->admin = User::factory()->admin()->create();
    $this->agent = User::factory()->agent()->create();
    $this->otherAgent = User::factory()->agent()->create();
    $this->assigned = Ticket::factory()->assignedTo($this->agent)->create();
    $this->unassigned = Ticket::factory()->unassigned()->create();
});

test('view any is allowed for everyone', function () {
    expect($this->policy->viewAny($this->admin))->toBeTrue();
    expect($this->policy->viewAny($this->agent))->toBeTrue();
});

test('create is allowed for everyone', function () {
    expect($this->policy->create($this->admin))->toBeTrue();
    expect($this->policy->create($this->agent))->toBeTrue();
});

test('admin can view and update any ticket', function () {
    foreach ([$this->assigned, $this->unassigned] as $ticket) {
        expect($this->policy->view($this->admin, $ticket))->toBeTrue();
        expect($this->policy->update($this->admin, $ticket))->toBeTrue();
    }
});

test('assigned agent can view and update own ticket', function () {
    expect($this->policy->view($this->agent, $this->assigned))->toBeTrue();
    expect($this->policy->update($this->agent, $this->assigned))->toBeTrue();
});

test('other agent cannot view or update ticket', function () {
    expect($this->policy->view($this->otherAgent, $this->assigned))->toBeFalse();
    expect($this->policy->update($this->otherAgent, $this->assigned))->toBeFalse();
});

test('agent cannot view or update unassigned ticket', function () {
    expect($this->policy->view($this->agent, $this->unassigned))->toBeFalse();
    expect($this->policy->update($this->agent, $this->unassigned))->toBeFalse();
});

test('only admin can assign', function () {
    expect($this->policy->assign($this->admin, $this->assigned))->toBeTrue();
    expect($this->policy->assign($this->admin, $this->unassigned))->toBeTrue();
    expect($this->policy->assign($this->agent, $this->assigned))->toBeFalse();
    expect($this->policy->assign($this->otherAgent, $this->unassigned))->toBeFalse();
});

test('gate view any and create', function () {
    expect(Gate::forUser($this->agent)->allows('viewAny', Ticket::class))->toBeTrue();
    expect(Gate::forUser($this->agent)->allows('create', Ticket::class))->toBeTrue();
    expect(Gate::forUser($this->admin)->allows('create', Ticket::class))->toBeTrue();
});

test('gate view and update for each actor', function () {
    foreach (['view', 'update'] as $ability) {
        expect(Gate::forUser($this->admin)->allows($ability, $this->unassigned))->toBeTrue("admin $ability unassigned");
        expect(Gate::forUser($this->admin)->allows($ability, $this->assigned))->toBeTrue("admin $ability assigned");
        expect(Gate::forUser($this->agent)->allows($ability, $this->assigned))->toBeTrue("owner $ability");
        expect(Gate::forUser($this->otherAgent)->denies($ability, $this->assigned))->toBeTrue("other $ability");
        expect(Gate::forUser($this->agent)->denies($ability, $this->unassigned))->toBeTrue("agent $ability unassigned");
    }
});

test('gate assign is admin only', function () {
    expect(Gate::forUser($this->admin)->allows('assign', $this->assigned))->toBeTrue();
    expect(Gate::forUser($this->agent)->denies('assign', $this->assigned))->toBeTrue();
    expect(Gate::forUser($this->otherAgent)->denies('assign', $this->assigned))->toBeTrue();
});
