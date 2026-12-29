<?php

namespace Tests\Feature\Crm\LeadActivityAndReportTest;

use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\User;

test('guests are sent to login from the lead page, activity log and report', function () {
    $lead = CrmLead::factory()->create();

    $this->get(route('crm.leads.show', $lead))->assertRedirect(route('login'));
    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'call', 'body' => 'x'])->assertRedirect(route('login'));
    $this->get(route('crm.reports.owners'))->assertRedirect(route('login'));
});

test('the lead page shows details and activities, and another agents lead is a 404', function () {
    $agent = User::factory()->agent()->create(['full_name' => 'Owner Agent']);
    $lead = CrmLead::factory()->ownedBy($agent)->create(['name' => 'Page Lead']);
    CrmActivity::factory()->create(['crm_lead_id' => $lead->crm_lead_id, 'user_id' => $agent->user_id, 'body' => 'Called about pricing']);

    $this->actingAs($agent)->get(route('crm.leads.show', $lead))->assertOk()
        ->assertSee('Page Lead')->assertSee('Owner Agent')->assertSee('Called about pricing')
        ->assertSee('id="activity-modal"', false)
        ->assertSee('<span aria-current="page">Page Lead</span>', false);

    $this->actingAs(User::factory()->agent()->create())->get(route('crm.leads.show', $lead))->assertNotFound();
    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'call', 'body' => 'Sneaky'])->assertNotFound();
    expect(CrmActivity::withoutGlobalScopes()->where('body', 'Sneaky')->exists())->toBeFalse();
});

test('logging an activity takes the author from the session and checks its input', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    $this->actingAs($agent);

    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'shout', 'body' => ''])->assertSessionHasErrors(['kind', 'body']);
    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'call', 'body' => 'x', 'occurred_at' => now()->addDays(2)->format('Y-m-d H:i')])
        ->assertSessionHasErrors('occurred_at');

    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'meeting', 'body' => 'Demo done', 'user_id' => User::factory()->create()->user_id])
        ->assertRedirect(route('crm.leads.show', $lead));

    $activity = CrmActivity::sole();
    expect($activity->user_id)->toBe($agent->user_id)->and($activity->kind)->toBe('meeting');
});

test('the owner report counts per owner and an agent sees only their own row', function () {
    $asha = User::factory()->agent()->create(['full_name' => 'Asha Report']);
    $ravi = User::factory()->agent()->create(['full_name' => 'Ravi Report']);
    $lead = CrmLead::factory()->ownedBy($asha)->status('contacted')->create();
    CrmLead::factory()->ownedBy($asha)->status('new')->create();
    CrmLead::factory()->ownedBy($asha)->inactive()->create();   // not counted
    CrmLead::factory()->ownedBy($ravi)->status('qualified')->create();
    CrmActivity::factory()->count(2)->create(['crm_lead_id' => $lead->crm_lead_id, 'user_id' => $asha->user_id]);

    $rows = $this->actingAs(User::factory()->admin()->create())->get(route('crm.reports.owners'))->assertOk()
        ->assertSee('Asha Report')->assertSee('Ravi Report')
        ->viewData('context')['rows']->keyBy('owner_name');
    expect($rows['Asha Report']->total)->toBe(2)->and($rows['Asha Report']->new)->toBe(1)
        ->and($rows['Asha Report']->contacted)->toBe(1)->and($rows['Asha Report']->activities)->toBe(2)
        ->and($rows['Ravi Report']->qualified)->toBe(1);

    $this->actingAs($ravi)->get(route('crm.reports.owners'))->assertOk()
        ->assertSee('Ravi Report')->assertDontSee('Asha Report')
        ->assertSee('<span aria-current="page">Owner report</span>', false);
});
