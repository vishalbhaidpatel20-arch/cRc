<?php

namespace Tests\Feature\Crm\CrmModulesApiTest;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('every crm module endpoint refuses a caller without a token in the api envelope', function () {
    foreach (['/api/crm/accounts', '/api/crm/contacts', '/api/crm/deals', '/api/crm/campaigns', '/api/crm/activities', '/api/crm/notifications', '/api/crm/deals/pipeline'] as $url) {
        $this->getJson($url)->assertUnauthorized()->assertJson(['success' => false]);
    }
});

test('accounts over the api: create owned by the caller, list only theirs, partial patch, deactivate', function () {
    $agent = User::factory()->agent()->create();
    CrmAccount::factory()->create(['name' => 'Not Theirs']);
    Sanctum::actingAs($agent);

    $id = $this->postJson('/api/crm/accounts', ['name' => 'Api Traders', 'city' => 'Surat', 'owner_id' => User::factory()->agent()->create()->user_id])
        ->assertCreated()->assertJsonPath('data.owner.id', $agent->user_id)->json('data.id');

    $this->getJson('/api/crm/accounts?search=traders')->assertOk()->assertJsonPath('data.data.0.name', 'Api Traders')->assertJsonCount(1, 'data.data');
    $this->patchJson("/api/crm/accounts/{$id}", ['industry' => 'Textiles'])->assertOk()
        ->assertJsonPath('data.industry', 'Textiles')->assertJsonPath('data.city', 'Surat');
    $this->postJson("/api/crm/accounts/{$id}/active")->assertOk()->assertJsonPath('data.is_active', false);

    $this->getJson('/api/crm/accounts/'.CrmAccount::withoutGlobalScopes()->where('name', 'Not Theirs')->value('crm_account_id'))
        ->assertNotFound()->assertJson(['success' => false, 'message' => 'Not found.']);
});

test('deals over the api: forward-only stage moves, history, pipeline', function () {
    $agent = User::factory()->agent()->create();
    $account = CrmAccount::factory()->ownedBy($agent)->create();
    Sanctum::actingAs($agent);

    $id = $this->postJson('/api/crm/deals', ['name' => 'Api deal', 'crm_account_id' => $account->crm_account_id, 'stage' => 'qualified', 'amount' => 1000])
        ->assertCreated()->assertJsonPath('data.chance', 20)->assertJsonPath('data.account.id', $account->crm_account_id)->json('data.id');

    $this->postJson("/api/crm/deals/{$id}/stage", ['stage' => 'proposal'])->assertOk()->assertJsonPath('data.stage', 'proposal');
    $this->postJson("/api/crm/deals/{$id}/stage", ['stage' => 'qualified'])->assertUnprocessable()->assertJsonValidationErrors('stage');
    $this->getJson("/api/crm/deals/{$id}")->assertOk()->assertJsonCount(2, 'data.stage_history');
    $this->getJson('/api/crm/deals/pipeline')->assertOk()->assertJsonPath('data.stages.proposal.count', 1)->assertJsonPath('data.stages.proposal.weighted', 500);
});

test('contacts and campaigns over the api, members included', function () {
    $agent = User::factory()->agent()->create();
    $account = CrmAccount::factory()->ownedBy($agent)->create();
    Sanctum::actingAs($agent);

    $contactId = $this->postJson('/api/crm/contacts', ['crm_account_id' => $account->crm_account_id, 'name' => 'Api Person'])->assertCreated()->json('data.id');
    $this->postJson('/api/crm/contacts', ['crm_account_id' => CrmAccount::factory()->create()->crm_account_id, 'name' => 'X'])
        ->assertUnprocessable()->assertJsonValidationErrors('crm_account_id');

    $campaignId = $this->postJson('/api/crm/campaigns', ['name' => 'Api campaign', 'channel' => 'sms', 'status' => 'active'])->assertCreated()->json('data.id');
    $this->postJson("/api/crm/campaigns/{$campaignId}/members", ['contact_ids' => [$contactId]])->assertOk()->assertJsonPath('data.added', 1);
    $this->getJson("/api/crm/campaigns/{$campaignId}/members")->assertOk()->assertJsonPath('data.0.name', 'Api Person');
    $this->getJson("/api/crm/campaigns/{$campaignId}/results")->assertOk()->assertJsonPath('data.members', 1);
});

test('planned work over the api: plan, change while open, finish once', function () {
    $agent = User::factory()->agent()->create();
    Sanctum::actingAs($agent);

    $id = $this->postJson('/api/crm/activities', ['kind' => 'call', 'title' => 'Api call', 'due_at' => '2027-03-01 09:00', 'tz' => 'UTC'])
        ->assertCreated()->assertJsonPath('data.status', 'open')->assertJsonPath('data.due_at', '2027-03-01T09:00:00+00:00')->json('data.id');

    $this->getJson('/api/crm/activities?kind=call')->assertOk()->assertJsonPath('data.data.0.title', 'Api call');
    $this->patchJson("/api/crm/activities/{$id}", ['title' => 'Api call renamed'])->assertOk()->assertJsonPath('data.title', 'Api call renamed');
    $this->postJson("/api/crm/activities/{$id}/finish", ['status' => 'done', 'outcome' => 'voicemail'])->assertOk()->assertJsonPath('data.outcome', 'voicemail');
    $this->postJson("/api/crm/activities/{$id}/finish", ['status' => 'cancelled'])->assertForbidden();

    $foreign = CrmActivity::factory()->planned()->create();
    $this->getJson("/api/crm/activities/{$foreign->crm_activity_id}")->assertNotFound();
});

test('a lead converts over the api, and the crm notifications are the callers own', function () {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('qualified')->create();
    Sanctum::actingAs($admin);

    $this->postJson("/api/crm/leads/{$lead->crm_lead_id}/convert", ['account_mode' => 'new', 'account_name' => 'Api Co', 'contact_name' => 'Api Contact', 'create_deal' => true, 'deal_name' => 'Api Co deal'])
        ->assertOk()->assertJsonPath('data.lead.can_convert', false)->assertJsonPath('data.account.name', 'Api Co');
    expect(CrmDeal::where('name', 'Api Co deal')->value('owner_id'))->toBe($agent->user_id)
        ->and(CrmContact::where('name', 'Api Contact')->value('owner_id'))->toBe($agent->user_id);

    // The admin gave the agent a deal: it shows in the agent's CRM notifications only.
    $this->postJson('/api/crm/campaigns', ['name' => 'Admin campaign', 'channel' => 'email', 'status' => 'planned', 'owner_id' => $agent->user_id])->assertCreated();
    Sanctum::actingAs($agent);
    $this->getJson('/api/crm/notifications')->assertOk()->assertJsonPath('data.unread', 1)->assertJsonPath('data.items.0.tag', 'Assigned');
    $this->postJson('/api/crm/notifications/read')->assertOk();
    expect($agent->crmNotifications()->whereNull('read_at')->count())->toBe(0)
        ->and(CrmCampaign::where('name', 'Admin campaign')->value('owner_id'))->toBe($agent->user_id);
});
