<?php

namespace Tests\Feature\Crm\DealPipelineAndConversionTest;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\User;
use App\Notifications\Crm\CrmDealClosed;
use App\Services\CrmDealStages;

function deal(User $owner, array $over = []): CrmDeal
{
    $account = CrmAccount::factory()->ownedBy($owner)->create();

    return app(CrmDealStages::class)->create($over + [
        'name' => 'Plan', 'crm_account_id' => $account->crm_account_id, 'stage' => 'qualified', 'amount' => 1000,
        'chance' => 20, 'owner_id' => $owner->user_id, 'is_active' => true,
    ], $owner);
}

test('a deal moves forward only, writes its stage history and is read-only once won', function () {
    $agent = User::factory()->agent()->create();
    $deal = deal($agent);
    $this->actingAs($agent);

    $this->post(route('crm.deals.stage', $deal), ['stage' => 'negotiation'])->assertRedirect();
    $this->post(route('crm.deals.stage', $deal), ['stage' => 'proposal'])->assertSessionHasErrors('stage');
    $this->post(route('crm.deals.stage', $deal), ['stage' => 'won'])->assertRedirect();

    $deal->refresh();
    expect($deal->stage)->toBe('won')->and($deal->chance)->toBe(100)->and($deal->closed_at)->not->toBeNull();
    expect($deal->stageHistory()->reorder('crm_deal_stage_id')->get()->map(fn ($h) => [$h->from_stage, $h->to_stage])->all())
        ->toBe([[null, 'qualified'], ['qualified', 'negotiation'], ['negotiation', 'won']]);

    // Won is final: no more changes, through either form.
    $this->post(route('crm.deals.stage', $deal), ['stage' => 'lost', 'lost_reason' => 'x'])->assertForbidden();
    $this->put(route('crm.deals.update', $deal), ['name' => 'Renamed'])->assertForbidden();
    $this->get(route('crm.deals.show', $deal))->assertOk()->assertSee('final and read-only');
});

test('a lost deal needs a reason, and the admins hear when an agent closes a deal', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();
    $deal = deal($agent);
    $this->actingAs($agent);

    $this->post(route('crm.deals.stage', $deal), ['stage' => 'lost'])->assertSessionHasErrors('lost_reason');
    $this->post(route('crm.deals.stage', $deal), ['stage' => 'lost', 'lost_reason' => 'Went with a rival'])->assertRedirect();

    expect($deal->fresh()->lost_reason)->toBe('Went with a rival')->and($deal->fresh()->chance)->toBe(0);
    $notice = $admin->crmNotifications()->sole();
    expect($notice->type)->toBe(CrmDealClosed::class)->and($notice->data['stage'])->toBe('lost');
});

test('the pipeline board shows open deals by stage, only the agents own', function () {
    $agent = User::factory()->agent()->create();
    deal($agent, ['name' => 'Board Mine', 'stage' => 'proposal']);
    deal(User::factory()->agent()->create(), ['name' => 'Board Theirs']);

    $this->actingAs($agent)->get(route('crm.deals.board'))->assertOk()
        ->assertSee('Board Mine')->assertDontSee('Board Theirs')->assertSee('Pipeline board');
    $this->get(route('crm.deals.index'))->assertOk()->assertSee('win rate');
});

test('a qualified lead converts once into a new account, a contact and a deal, then is read-only', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('qualified')->create(['name' => 'Kiran Rao', 'company_name' => 'Rao Exports', 'email' => 'kiran@example.test']);
    $this->actingAs($agent);

    $this->get(route('crm.leads.show', $lead))->assertOk()->assertSee('Convert lead');
    $this->post(route('crm.leads.convert', $lead), [
        'account_mode' => 'new', 'account_name' => 'Rao Exports', 'contact_name' => 'Kiran Rao',
        'create_deal' => '1', 'deal_name' => 'Rao first order', 'deal_amount' => 50000,
    ])->assertRedirect(route('crm.leads.show', $lead))->assertSessionHasNoErrors();

    $lead->refresh();
    $account = CrmAccount::findOrFail($lead->converted_account_id);
    $contact = CrmContact::findOrFail($lead->converted_contact_id);
    $deal = CrmDeal::findOrFail($lead->converted_deal_id);
    expect($account->name)->toBe('Rao Exports')->and($account->owner_id)->toBe($agent->user_id)
        ->and($contact->crm_account_id)->toBe($account->crm_account_id)->and($contact->email)->toBe('kiran@example.test')
        ->and($deal->crm_lead_id)->toBe($lead->crm_lead_id)->and($deal->stageHistory()->count())->toBe(1);

    // Converted: final. A second convert, an edit or a new activity is refused.
    $this->post(route('crm.leads.convert', $lead), ['account_mode' => 'new', 'account_name' => 'Again', 'contact_name' => 'Again'])->assertForbidden();
    $this->put(route('crm.leads.update', $lead), ['name' => 'Changed'])->assertForbidden();
    $this->post(route('crm.leads.activities.store', $lead), ['kind' => 'note', 'body' => 'x'])->assertForbidden();
    expect(CrmAccount::where('name', 'Again')->exists())->toBeFalse();
});

test('a lead that is not qualified cannot be converted, and an agent cannot convert into someone elses account', function () {
    $agent = User::factory()->agent()->create();
    $this->actingAs($agent);

    $new = CrmLead::factory()->ownedBy($agent)->create();
    $this->post(route('crm.leads.convert', $new), ['account_mode' => 'new', 'account_name' => 'A', 'contact_name' => 'B'])->assertForbidden();

    $qualified = CrmLead::factory()->ownedBy($agent)->status('qualified')->create();
    $foreign = CrmAccount::factory()->create();
    $this->post(route('crm.leads.convert', $qualified), ['account_mode' => 'existing', 'crm_account_id' => $foreign->crm_account_id, 'contact_name' => 'B'])
        ->assertSessionHasErrors('crm_account_id');
    expect($qualified->fresh()->converted_at)->toBeNull();
});

test('converting into an existing account adds the contact there, without a deal when not asked', function () {
    $agent = User::factory()->agent()->create();
    $account = CrmAccount::factory()->ownedBy($agent)->create();
    $lead = CrmLead::factory()->ownedBy($agent)->status('qualified')->create();

    $this->actingAs($agent)->post(route('crm.leads.convert', $lead), [
        'account_mode' => 'existing', 'crm_account_id' => $account->crm_account_id, 'contact_name' => 'Meena Iyer',
    ])->assertSessionHasNoErrors();

    expect($lead->fresh()->converted_deal_id)->toBeNull()
        ->and($account->contacts()->where('name', 'Meena Iyer')->exists())->toBeTrue();
});

test('an activity on a lead an agent owns is visible to them even when someone else logged it', function () {
    $agent = User::factory()->agent()->create();
    $lead = CrmLead::factory()->ownedBy($agent)->create();
    CrmActivity::factory()->create(['crm_lead_id' => $lead->crm_lead_id, 'body' => 'Logged by an admin']);
    CrmActivity::factory()->create(['body' => 'Not about my records']);

    $this->actingAs($agent);
    expect(CrmActivity::pluck('body')->all())->toBe(['Logged by an admin']);
});
