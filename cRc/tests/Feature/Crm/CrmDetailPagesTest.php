<?php

namespace Tests\Feature\Crm\CrmDetailPagesTest;

use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmLead;
use App\Models\User;

test('the lead list and page show status cards, and the list filters by converted', function () {
    $agent = User::factory()->agent()->create();
    CrmLead::factory()->ownedBy($agent)->create(['name' => 'Still New']);
    CrmLead::factory()->ownedBy($agent)->status('qualified')->create(['name' => 'Became Customer', 'converted_at' => now()]);
    $this->actingAs($agent);

    $this->get(route('crm.leads.index', ['lead_status' => 'converted']))->assertOk()
        ->assertSee('Became Customer')->assertDontSee('Still New')->assertSee('<nav class="crm-cards"', false)->assertSeeInOrder(['All leads', '02', 'New', '01', 'Converted', '01']);

    $this->get(route('crm.leads.show', CrmLead::where('name', 'Became Customer')->sole()))->assertOk()
        ->assertSee('Became Customer')->assertSee('<nav class="crm-cards"', false)->assertDontSee('<article class="crm-sheet"', false);
});

test('a task has its own page with cards, details and edit and finish while open', function () {
    $agent = User::factory()->agent()->create();
    $contact = CrmContact::factory()->ownedBy($agent)->create(['name' => 'Linked Person']);
    $task = CrmActivity::factory()->planned('task')->create(['user_id' => $agent->user_id, 'title' => 'Send the quote', 'crm_contact_id' => $contact->crm_contact_id]);

    $this->get(route('crm.activities.show', $task))->assertRedirect(route('login'));

    $this->actingAs($agent)->get(route('crm.tasks.index'))->assertOk()->assertSee(route('crm.activities.show', $task), false)
        ->assertSeeInOrder(['Open', '01', 'All tasks', '01', 'Overdue', '00']);
    $this->get(route('crm.activities.show', $task))->assertOk()
        ->assertSee('Tasks</a><i>›</i>Details', false)->assertSee('Send the quote')->assertSee('Linked Person')
        ->assertSee('id="finish-'.$task->crm_activity_id.'"', false)->assertSee('<span aria-current="page">Send the quote</span>', false);

    $task->update(['status' => 'done', 'occurred_at' => now()]);
    $this->get(route('crm.activities.show', $task))->assertOk()->assertDontSee('id="finish-'.$task->crm_activity_id.'"', false)
        ->assertSee('finished items are final');
});

test('a lead record presents its details and related activity sections', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create(['name' => 'Record Example', 'email' => 'record@example.test']);
    CrmActivity::factory()->create(['crm_lead_id' => $lead->crm_lead_id, 'kind' => 'note', 'body' => 'Discuss the revised quote']);
    $planned = CrmActivity::factory()->planned('meeting')->create(['crm_lead_id' => $lead->crm_lead_id, 'title' => 'Review proposal']);

    $this->actingAs($agent)->get(route('crm.leads.show', $lead))->assertOk()
        ->assertSee('Related information')->assertSee('Lead information')->assertSee('Activity timeline')
        ->assertSee('Discuss the revised quote')->assertSee('Review proposal')
        ->assertSee('mailto:record@example.test', false)->assertSee(route('crm.activities.show', $planned), false);
});

test('lead detail previous and next links follow the lead list order', function () {
    $agent = User::factory()->agent()->create();
    $first = CrmLead::factory()->ownedBy($agent)->create(['created_at' => now()->subDays(2)]);
    $middle = CrmLead::factory()->ownedBy($agent)->create(['created_at' => now()->subDay()]);
    $last = CrmLead::factory()->ownedBy($agent)->create(['created_at' => now()]);
    $this->actingAs($agent)->get(route('crm.leads.show', $middle))->assertOk()
        ->assertSee('href="'.route('crm.leads.show', $last).'"', false)
        ->assertSee('href="'.route('crm.leads.show', $first).'"', false);
});

test('an agent sees work on a record they own even when it is for someone else, and nothing else', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    $onMyLead = CrmActivity::factory()->planned('meeting')->create(['crm_lead_id' => $lead->crm_lead_id]);
    $notMine = CrmActivity::factory()->planned('meeting')->create();
    $logEntry = CrmActivity::factory()->create(['crm_lead_id' => $lead->crm_lead_id]);

    $this->actingAs($agent);
    $this->get(route('crm.activities.show', $onMyLead))->assertOk();
    $this->get(route('crm.activities.show', $notMine))->assertNotFound();
    $this->get(route('crm.activities.show', $logEntry))->assertNotFound();   // log entries live on their lead's page
});
