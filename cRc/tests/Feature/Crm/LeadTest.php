<?php

namespace Tests\Feature\Crm\LeadTest;

use App\Models\CrmLead;
use App\Models\CrmSource;
use App\Models\User;

function payload(array $over = []): array
{
    return $over + ['name' => 'Asha Verma', 'company_name' => 'Example Foods', 'email' => 'asha@example.test', 'phone' => '9800000000', 'score' => 40];
}

test('guests are sent to login and every signed-in user may open the list', function () {
    $lead = CrmLead::factory()->create();

    foreach ([route('crm.leads.index'), route('crm.leads.create'), route('crm.leads.edit', $lead)] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    $this->post(route('crm.leads.store'), payload())->assertRedirect(route('login'));
    $this->patch(route('crm.leads.active', $lead))->assertRedirect(route('login'));

    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create()] as $user) {
        $this->actingAs($user)->get(route('crm.leads.index'))->assertOk()->assertSee('+ New lead');
    }
});

test('an agent sees only the leads they own and an admin sees all', function () {
    $mine = User::factory()->agent()->create();
    CrmLead::factory()->ownedBy($mine)->create(['name' => 'Lead Of Mine']);
    CrmLead::factory()->create(['name' => 'Lead Of Another']);

    $this->actingAs($mine)->get(route('crm.leads.index'))->assertOk()
        ->assertSee('Lead Of Mine')->assertDontSee('Lead Of Another');

    $this->actingAs(User::factory()->admin()->create())->get(route('crm.leads.index'))->assertOk()
        ->assertSee('Lead Of Mine')->assertSee('Lead Of Another');
});

test('anothers lead is a 404 for an agent, whatever they send', function () {
    $lead = CrmLead::factory()->create(['name' => 'Not Yours']);
    $this->actingAs(User::factory()->agent()->create());

    $this->get(route('crm.leads.edit', $lead))->assertNotFound();
    $this->put(route('crm.leads.update', $lead), [])->assertNotFound();
    $this->patch(route('crm.leads.active', $lead))->assertNotFound();
    expect($lead->fresh()->name)->toBe('Not Yours')->and($lead->fresh()->is_active)->toBeTrue();
});

test('an agent creates a lead they own, starting as new, and cannot pick another owner', function () {
    $agent = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();

    $this->actingAs($agent)->post(route('crm.leads.store'), payload(['status' => 'qualified', 'owner_id' => $other->user_id]))
        ->assertRedirect(route('crm.leads.index'))->assertSessionHas('highlight');

    $lead = CrmLead::withoutGlobalScopes()->firstWhere('email', 'asha@example.test');
    expect($lead->owner_id)->toBe($agent->user_id)->and($lead->status)->toBe('new')->and($lead->is_active)->toBeTrue();
});

test('an admin picks the owner and only an active agent can be chosen', function () {
    $this->actingAs(User::factory()->admin()->create());
    $agent = User::factory()->agent()->create();

    $this->post(route('crm.leads.store'), payload(['owner_id' => User::factory()->agent()->inactive()->create()->user_id]))
        ->assertSessionHasErrors('owner_id');
    $removed = User::factory()->agent()->create();
    $removed->delete();   // soft delete
    $this->post(route('crm.leads.store'), payload(['owner_id' => $removed->user_id]))->assertSessionHasErrors('owner_id');

    $this->post(route('crm.leads.store'), payload(['owner_id' => $agent->user_id]))->assertSessionHasNoErrors();
    expect(CrmLead::firstWhere('email', 'asha@example.test')->owner_id)->toBe($agent->user_id);
});

test('an agent cannot hand a lead to someone else when editing', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();

    $this->actingAs($agent)->put(route('crm.leads.update', $lead), payload(['status' => 'new', 'owner_id' => User::factory()->agent()->create()->user_id]))
        ->assertRedirect(route('crm.leads.index'));

    expect($lead->fresh()->owner_id)->toBe($agent->user_id);
});

test('the form is validated by its request', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('crm.leads.store'), [])->assertSessionHasErrors('name');
    $this->post(route('crm.leads.store'), payload(['email' => 'nope', 'score' => 101, 'crm_source_id' => 99999]))
        ->assertSessionHasErrors(['email', 'score', 'crm_source_id']);
    $this->post(route('crm.leads.store'), payload(['crm_source_id' => CrmSource::factory()->inactive()->create()->crm_source_id]))
        ->assertSessionHasErrors('crm_source_id');
    expect(CrmLead::count())->toBe(0);
});

test('status only moves forward and a lost lead is final', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('contacted')->create();
    $this->actingAs($agent);

    $this->put(route('crm.leads.update', $lead), payload(['status' => 'new']))->assertSessionHasErrors('status');
    expect($lead->fresh()->status)->toBe('contacted');

    $this->put(route('crm.leads.update', $lead), payload(['status' => 'qualified']))->assertSessionHasNoErrors();   // skipping is fine
    expect($lead->fresh()->status)->toBe('qualified');

    // Closing needs at least one logged activity first (rule from mini-crm).
    $this->put(route('crm.leads.update', $lead), payload(['status' => 'lost']))
        ->assertSessionHasErrors(['status' => 'Log at least one activity before marking this lead as Lost.']);
    expect($lead->fresh()->status)->toBe('qualified');

    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'call', 'body' => 'Not interested this year.'])->assertRedirect(route('crm.leads.show', $lead));
    $this->put(route('crm.leads.update', $lead), payload(['status' => 'lost']))->assertSessionHasNoErrors();
    $this->put(route('crm.leads.update', $lead), payload(['name' => 'Changed', 'status' => 'lost']))->assertForbidden();   // read-only now
    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'note', 'body' => 'Late note'])->assertForbidden();
    $this->get(route('crm.leads.edit', $lead))->assertForbidden();
    expect($lead->fresh()->name)->not->toBe('Changed');
});

test('a lead is deactivated, never deleted', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();

    $this->actingAs($agent)->patch(route('crm.leads.active', $lead))->assertRedirect();
    expect($lead->fresh()->is_active)->toBeFalse();

    $this->get(route('crm.leads.index'))->assertDontSee($lead->name);
    $this->get(route('crm.leads.index', ['status' => 'all']))->assertSee($lead->name);

    $this->patch(route('crm.leads.active', $lead));
    expect($lead->fresh()->is_active)->toBeTrue();
});

test('the list filters by search status source and owner', function () {
    $admin = User::factory()->admin()->create();
    $source = CrmSource::factory()->create(['name' => 'Zeta source']);
    $owner = User::factory()->agent()->create();
    CrmLead::factory()->ownedBy($owner)->create(['name' => 'Alpha Person', 'crm_source_id' => $source->crm_source_id, 'status' => 'qualified']);
    CrmLead::factory()->create(['name' => 'Beta Person', 'status' => 'new']);
    $this->actingAs($admin);

    $names = fn (array $q) => $this->get(route('crm.leads.index', $q))->viewData('context')['leads']->pluck('name')->all();

    expect($names(['q' => 'Alpha']))->toBe(['Alpha Person']);
    expect($names(['lead_status' => 'new']))->toBe(['Beta Person']);
    expect($names(['source_id' => $source->crm_source_id]))->toBe(['Alpha Person']);
    expect($names(['owner_id' => $owner->user_id]))->toBe(['Alpha Person']);
    expect($names(['lead_status' => 'bogus']))->toHaveCount(2);   // unknown value = no filter
});

test('the list page has its grid, pins, pop-ups, breadcrumb and active sidebar link', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();

    $this->actingAs($agent)->get(route('crm.leads.index'))->assertOk()
        ->assertSee('<table class="list" data-grid>', false)
        ->assertSee('data-pin="lead" data-id="'.$lead->crm_lead_id.'"', false)
        ->assertSee('id="lead-modal"', false)
        ->assertSee('id="lead-edit-'.$lead->crm_lead_id.'"', false)
        ->assertSee('data-region="results"', false)
        ->assertDontSee('<th>Owner</th>', false)   // admins only
        ->assertSee('<span aria-current="page">Leads</span>', false)
        ->assertSee('<html lang="en" data-module="crm">', false)
        ->assertSee('class="side-link active" href="'.route('crm.leads.index').'"', false);

    $this->actingAs(User::factory()->admin()->create())->get(route('crm.leads.edit', $lead))->assertOk()
        ->assertSee('<span aria-current="page">Edit</span>', false);
});

test('a failed pop-up submit reopens only its own pop-up', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->from(route('crm.leads.index'))->post(route('crm.leads.store'), ['_modal' => 'lead-new', 'name' => ''])->assertRedirect(route('crm.leads.index'));
    $this->get(route('crm.leads.index'))->assertSee('data-open', false);
});
