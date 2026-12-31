<?php

namespace Tests\Unit\Crm\CrmRepositoriesTest;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\User;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use Illuminate\Support\Facades\DB;

test('a listing filters, ignores an unknown sort column and counts in the same query', function () {
    $owner = User::factory()->agent()->create();
    $a = CrmAccount::factory()->ownedBy($owner)->create(['name' => 'Alpha', 'city' => 'Pune']);
    CrmAccount::factory()->ownedBy($owner)->create(['name' => 'Beta', 'city' => 'Rajkot']);
    CrmContact::factory()->count(2)->create(['crm_account_id' => $a->crm_account_id]);
    CrmAccount::factory()->ownedBy($owner)->inactive()->create(['name' => 'Gamma']);

    $repo = app(CrmAccountRepository::class);
    expect($repo->listing(['city' => 'Pune'], 20)->pluck('name')->all())->toBe(['Alpha'])
        ->and($repo->listing(['sort' => 'password; drop'], 20)->pluck('name')->all())->toBe(['Alpha', 'Beta'])
        ->and($repo->listing(['active' => 'inactive'], 20)->pluck('name')->all())->toBe(['Gamma']);

    DB::enableQueryLog();
    $rows = $repo->listing([], 20);
    expect($rows->firstWhere('name', 'Alpha')->contacts_count)->toBe(2);
    $rows->each(fn ($r) => $r->owner?->full_name);   // already loaded: no query per row
    expect(count(DB::getQueryLog()))->toBe(3);       // count, page, owners
});

test('the pipeline groups open deals per stage with weighted amounts and the win rate', function () {
    CrmDeal::factory()->stage('proposal')->create(['amount' => 1000]);
    CrmDeal::factory()->stage('proposal')->create(['amount' => 3000]);
    CrmDeal::factory()->stage('won')->create(['amount' => 500]);
    CrmDeal::factory()->stage('lost')->create();
    CrmDeal::factory()->stage('lost')->create();
    CrmDeal::factory()->stage('lost')->create();

    $p = app(CrmDealRepository::class)->pipeline();
    expect($p['stages']['proposal'])->toBe(['count' => 2, 'amount' => 4000.0, 'weighted' => 2000.0])
        ->and($p['stages']['qualified']['count'])->toBe(0)
        ->and($p['won'])->toBe(1)->and($p['lost'])->toBe(3)->and($p['win_rate'])->toBe(25);
});

test('campaign members are added once each and the results count from the data', function () {
    $campaign = CrmCampaign::factory()->create();
    $lead = CrmLead::factory()->create(['crm_campaign_id' => $campaign->crm_campaign_id]);
    $contact = CrmContact::factory()->create();
    $repo = app(CrmCampaignRepository::class);

    expect($repo->addMembers($campaign, [$lead->crm_lead_id, $lead->crm_lead_id], [$contact->crm_contact_id]))->toBe(2)
        ->and($repo->addMembers($campaign, [$lead->crm_lead_id], []))->toBe(0);

    $campaign->members()->whereNotNull('crm_contact_id')->update(['status' => 'responded']);
    expect($repo->results($campaign))->toMatchArray(['members' => 2, 'contacted' => 1, 'responded' => 1, 'leads' => 1, 'converted' => 0]);
});

test('planned work lists by kind and status and is finished only once', function () {
    $user = User::factory()->agent()->create();
    $task = CrmActivity::factory()->planned('task')->create(['user_id' => $user->user_id]);
    CrmActivity::factory()->planned('call')->create(['user_id' => $user->user_id]);
    CrmActivity::factory()->create();   // a lead log entry: not planned work

    $repo = app(CrmActivityRepository::class);
    expect($repo->planned('task', [], 'UTC', 20)->pluck('crm_activity_id')->all())->toBe([$task->crm_activity_id]);

    $repo->finish($task, 'done');
    $repo->finish($task->fresh(), 'cancelled');
    expect($task->fresh()->status)->toBe('done')
        ->and($repo->planned('task', [], 'UTC', 20)->total())->toBe(0)
        ->and($repo->planned('task', ['status' => 'all'], 'UTC', 20)->total())->toBe(1);
});

test('dashboard sources count only visible active leads', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    CrmLead::factory()->ownedBy($agent)->inactive()->create(['crm_source_id' => $lead->crm_source_id]);
    CrmLead::factory()->create(['crm_source_id' => $lead->crm_source_id]);

    $this->actingAs($agent);
    $sources = app(CrmLeadRepository::class)->sourceCounts();
    expect($sources)->toHaveCount(1)->and((int) $sources->first()->total)->toBe(1);
});
