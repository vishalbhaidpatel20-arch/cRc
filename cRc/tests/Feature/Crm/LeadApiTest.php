<?php

namespace Tests\Feature\Crm\LeadApiTest;

use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('login gives a token for a good password and refuses everyone else', function () {
    $user = User::factory()->agent()->create(['email' => 'api@example.test']);

    $this->postJson(route('api.login'), ['email' => 'api@example.test', 'password' => 'password'])->assertOk()
        ->assertJsonPath('success', true)->assertJsonPath('data.user.id', $user->user_id)->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonStructure(['success', 'message', 'data' => ['token'], 'errors']);

    $this->postJson(route('api.login'), ['email' => 'api@example.test', 'password' => 'wrong'])->assertUnauthorized()
        ->assertJsonPath('success', false);
    $this->postJson(route('api.login'), [])->assertUnprocessable()
        ->assertJsonPath('success', false)->assertJsonStructure(['errors' => ['email', 'password']]);

    User::factory()->agent()->inactive()->create(['email' => 'off@example.test']);
    $this->postJson(route('api.login'), ['email' => 'off@example.test', 'password' => 'password'])->assertForbidden();

    $gone = User::factory()->agent()->create(['email' => 'gone@example.test']);
    $gone->delete();
    $this->postJson(route('api.login'), ['email' => 'gone@example.test', 'password' => 'password'])->assertUnauthorized();
});

test('a real token works until logout, and calls without one get a 401 in the envelope', function () {
    User::factory()->agent()->create(['email' => 'tok@example.test']);
    $token = $this->postJson(route('api.login'), ['email' => 'tok@example.test', 'password' => 'password'])->json('data.token');

    $this->withToken($token)->getJson(route('api.me'))->assertOk()->assertJsonPath('data.email', 'tok@example.test');
    $this->withToken($token)->postJson(route('api.logout'))->assertOk();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson(route('api.me'))->assertUnauthorized();
    $this->withoutToken()->getJson(route('api.crm.leads.index'))->assertUnauthorized()
        ->assertJson(['success' => false, 'data' => null]);
});

test('a deactivated users token stops working', function () {
    $user = User::factory()->agent()->create();
    Sanctum::actingAs($user);
    $user->forceFill(['is_active' => false])->save();

    $this->getJson(route('api.crm.leads.index'))->assertForbidden()->assertJsonPath('success', false);
});

test('an agent lists only their own leads and another agents lead is a 404', function () {
    $agent = User::factory()->agent()->create();
    $mine = CrmLead::factory()->ownedBy($agent)->create(['name' => 'Api Mine']);
    $other = CrmLead::factory()->create(['name' => 'Api Other']);
    Sanctum::actingAs($agent);

    $this->getJson(route('api.crm.leads.index'))->assertOk()
        ->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.name', 'Api Mine')->assertJsonPath('data.meta.total', 1);

    $this->getJson(route('api.crm.leads.show', $other))->assertNotFound()->assertJsonPath('message', 'Not found.');
    $this->patchJson(route('api.crm.leads.update', $other), ['name' => 'Hacked'])->assertNotFound();
    $this->postJson(route('api.crm.leads.activities.store', $other), ['kind' => 'call', 'body' => 'x'])->assertNotFound();
    expect($other->fresh()->name)->toBe('Api Other');

    $this->getJson(route('api.crm.leads.show', $mine))->assertOk()->assertJsonPath('data.id', $mine->crm_lead_id);
});

test('filters search and a whitelisted sort', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    CrmLead::factory()->create(['name' => 'Bravo', 'score' => 10, 'status' => 'new']);
    CrmLead::factory()->create(['name' => 'Alpha', 'score' => 90, 'status' => 'qualified']);

    $names = fn (array $q) => collect($this->getJson(route('api.crm.leads.index', $q))->assertOk()->json('data.data'))->pluck('name')->all();

    expect($names(['sort' => 'score', 'direction' => 'desc']))->toBe(['Alpha', 'Bravo']);
    expect($names(['sort' => 'name', 'direction' => 'asc']))->toBe(['Alpha', 'Bravo']);
    expect($names(['status' => 'new']))->toBe(['Bravo']);
    expect($names(['search' => 'alp']))->toBe(['Alpha']);
    expect($names(['sort' => 'password_hash']))->toHaveCount(2);   // not on the list: ignored, newest first
});

test('creating takes the owner from the token for agents and checks the input', function () {
    $agent = User::factory()->agent()->create();
    Sanctum::actingAs($agent);

    $this->postJson(route('api.crm.leads.store'), ['email' => 'nope'])->assertUnprocessable()
        ->assertJsonPath('success', false)->assertJsonStructure(['errors' => ['name', 'email']]);

    $id = $this->postJson(route('api.crm.leads.store'), ['name' => 'Api Lead', 'owner_id' => User::factory()->create()->user_id, 'status' => 'lost'])
        ->assertCreated()->assertJsonPath('data.status', 'new')->assertJsonPath('data.owner.id', $agent->user_id)->json('data.id');

    expect(CrmLead::find($id)->owner_id)->toBe($agent->user_id);
});

test('patch changes only what is sent and status only moves forward', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('contacted')->create(['name' => 'Keep Me', 'score' => 30]);
    Sanctum::actingAs($agent);

    $this->patchJson(route('api.crm.leads.update', $lead), ['score' => 75])->assertOk()
        ->assertJsonPath('data.score', 75)->assertJsonPath('data.name', 'Keep Me')->assertJsonPath('data.status', 'contacted');

    $this->patchJson(route('api.crm.leads.update', $lead), ['status' => 'new'])->assertUnprocessable()
        ->assertJsonPath('errors.status.0', 'A lead status only moves forward.');
});

test('closing a lead needs an activity, then it is read only', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('qualified')->create();
    Sanctum::actingAs($agent);

    $this->patchJson(route('api.crm.leads.update', $lead), ['status' => 'lost'])->assertUnprocessable()
        ->assertJsonPath('errors.status.0', 'Log at least one activity before marking this lead as Lost.');

    $this->postJson(route('api.crm.leads.activities.store', $lead), ['kind' => 'email', 'body' => 'Sent the final offer'])->assertCreated()
        ->assertJsonPath('data.kind', 'email')->assertJsonPath('data.by.id', $agent->user_id);
    $this->getJson(route('api.crm.leads.activities.index', $lead))->assertOk()->assertJsonCount(1, 'data');

    $this->patchJson(route('api.crm.leads.update', $lead), ['status' => 'lost'])->assertOk()->assertJsonPath('data.next_statuses', []);
    $this->patchJson(route('api.crm.leads.update', $lead), ['name' => 'Again'])->assertForbidden();
    $this->postJson(route('api.crm.leads.activities.store', $lead), ['kind' => 'note', 'body' => 'x'])->assertForbidden();
});

test('only admins assign a lead, and only to an active person', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    $other = User::factory()->agent()->create();

    Sanctum::actingAs($agent);
    $this->postJson(route('api.crm.leads.assign', $lead), ['owner_id' => $other->user_id])->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson(route('api.crm.leads.assign', $lead), ['owner_id' => User::factory()->inactive()->create()->user_id])->assertUnprocessable();
    $this->postJson(route('api.crm.leads.assign', $lead), ['owner_id' => $other->user_id])->assertOk()->assertJsonPath('data.owner.id', $other->user_id);
    expect($lead->fresh()->owner_id)->toBe($other->user_id);
});

test('deactivate and activate instead of delete', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    Sanctum::actingAs($agent);

    $this->postJson(route('api.crm.leads.active', $lead))->assertOk()->assertJsonPath('data.is_active', false);
    $this->deleteJson('/api/crm/leads/'.$lead->crm_lead_id)->assertStatus(405);
    expect(CrmLead::withoutGlobalScopes()->whereKey($lead->crm_lead_id)->exists())->toBeTrue();
});

test('sources and the owner report', function () {
    $agent = User::factory()->agent()->create(['full_name' => 'Report Agent']);
    $lead = CrmLead::factory()->ownedBy($agent)->status('new')->create();
    CrmActivity::factory()->create(['crm_lead_id' => $lead->crm_lead_id, 'user_id' => $agent->user_id]);
    CrmLead::factory()->create();   // someone else's
    Sanctum::actingAs($agent);

    $this->getJson(route('api.crm.sources'))->assertOk()->assertJsonFragment(['name' => 'Website']);
    $this->getJson(route('api.crm.reports.owners'))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.owner_name', 'Report Agent')->assertJsonPath('data.0.new', 1)->assertJsonPath('data.0.activities', 1);
});
