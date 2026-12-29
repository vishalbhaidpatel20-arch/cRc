<?php

namespace Tests\Feature\Crm\RecordModulesTest;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\User;
use App\Notifications\Crm\CrmRecordAssigned;

/** One record of each module, owned by $owner. @return array<string, \Illuminate\Database\Eloquent\Model> */
function records(User $owner): array
{
    $account = CrmAccount::factory()->ownedBy($owner)->create(['name' => 'Owned Account']);
    $contact = CrmContact::factory()->ownedBy($owner)->create(['crm_account_id' => $account->crm_account_id, 'name' => 'Owned Contact']);
    $deal = CrmDeal::factory()->ownedBy($owner)->create(['crm_account_id' => $account->crm_account_id, 'crm_contact_id' => $contact->crm_contact_id, 'name' => 'Owned Deal']);
    $campaign = CrmCampaign::factory()->ownedBy($owner)->create(['name' => 'Owned Campaign']);

    return ['accounts' => $account, 'contacts' => $contact, 'deals' => $deal, 'campaigns' => $campaign];
}

/** A valid create form for each module. */
function payload(string $slug, User $owner): array
{
    $account = CrmAccount::factory()->ownedBy($owner)->create();

    return match ($slug) {
        'accounts' => ['name' => 'Example Traders', 'industry' => 'Retail', 'city' => 'Ahmedabad', 'country' => 'India'],
        'contacts' => ['crm_account_id' => $account->crm_account_id, 'name' => 'Riya Shah', 'email' => 'riya@example.test'],
        'deals' => ['name' => 'Annual plan', 'crm_account_id' => $account->crm_account_id, 'stage' => 'qualified', 'amount' => 120000],
        'campaigns' => ['name' => 'Spring mailer', 'channel' => 'email', 'status' => 'planned', 'budget' => 5000],
    };
}

const MODELS = ['accounts' => CrmAccount::class, 'contacts' => CrmContact::class, 'deals' => CrmDeal::class, 'campaigns' => CrmCampaign::class];

dataset('modules', ['accounts', 'contacts', 'deals', 'campaigns']);

test('CRM record lists load edit forms only when requested', function (string $slug) {
    $admin = User::factory()->admin()->create();
    $record = records($admin)[$slug];
    $this->actingAs($admin);

    $index = $this->get(route("crm.{$slug}.index"))->assertOk();
    $model = $index->viewData('page')['props']['model'];
    expect($model['editModal'])->toBeNull();
    $this->assertArrayNotHasKey('recordsRows2', $model);

    $headers = ['X-Inertia' => 'true'];
    if ($index->viewData('page')['version']) {
        $headers['X-Inertia-Version'] = $index->viewData('page')['version'];
    }
    $this->get(route("crm.{$slug}.edit", $record), $headers)
        ->assertOk()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('props.model.formType', $slug)
        ->assertJsonPath('props.model.modal.action', route("crm.{$slug}.update", $record));
})->with('modules');

test('a validation error reopens one CRM edit popup with the submitted values', function (string $slug) {
    $admin = User::factory()->admin()->create();
    $record = records($admin)[$slug];
    $singular = match ($slug) {
        'accounts' => 'account',
        'campaigns' => 'campaign',
        'contacts' => 'contact',
        'deals' => 'deal',
    };
    $marker = $singular.'-edit-'.$record->getKey();
    $data = payload($slug, $admin);
    $data['name'] = '';

    $this->actingAs($admin)->from(route("crm.{$slug}.index"))
        ->put(route("crm.{$slug}.update", $record), $data + ['_modal' => $marker])
        ->assertRedirect(route("crm.{$slug}.index"))
        ->assertSessionHasErrors('name');

    expect(session('_old_input._modal'))->toBe($marker);
    expect(old('_modal'))->toBe($marker)->and(session('errors')->any())->toBeTrue();

    $model = $this->withCookie(config('session.cookie'), session()->getId())
        ->get(route("crm.{$slug}.index"))->assertOk()
        ->viewData('page')['props']['model'];
    expect($model['editModal'])->not->toBeNull();
    $fields = $model['editModal']['fields']['form']['fieldsRows'];
    $nameField = collect($fields)->first(fn ($field) => ($field['name3'] ?? null) === 'name');

    expect($model['editModal']['modal']['marker'])->toBe($marker)
        ->and($model['editModal']['modal']['shouldOpen'])->toBe('data-open')
        ->and($nameField['showName'])->toBeTrue()
        ->and($nameField['value2'])->toBe('');
})->with('modules');

test('guests are sent to login from every page of the module', function (string $slug) {
    $record = records(User::factory()->agent()->create())[$slug];

    foreach ([route("crm.{$slug}.index"), route("crm.{$slug}.create"), route("crm.{$slug}.show", $record), route("crm.{$slug}.edit", $record)] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
    $this->post(route("crm.{$slug}.store"), [])->assertRedirect(route('login'));
    $this->patch(route("crm.{$slug}.active", $record))->assertRedirect(route('login'));
})->with('modules');

test('every page renders for the owner and the admin, and lists only the owners records to an agent', function (string $slug) {
    $agent = User::factory()->agent()->create();
    $mine = records($agent)[$slug];
    $theirs = records(User::factory()->agent()->create())[$slug];
    $theirs->update(['name' => 'Someone Else Record']);

    $this->actingAs($agent);
    $this->get(route("crm.{$slug}.index"))->assertOk()->assertSee($mine->name)->assertDontSee('Someone Else Record');
    $this->get(route("crm.{$slug}.show", $mine))->assertOk()->assertSee($mine->name);
    $this->get(route("crm.{$slug}.create"))->assertOk();
    $this->get(route("crm.{$slug}.edit", $mine))->assertOk();

    $this->actingAs(User::factory()->admin()->create())->get(route("crm.{$slug}.index"))->assertOk()
        ->assertSee($mine->name)->assertSee('Someone Else Record');
})->with('modules');

test('another agents record is a 404 and stays unchanged', function (string $slug) {
    $record = records(User::factory()->agent()->create())[$slug];
    $this->actingAs(User::factory()->agent()->create());

    $this->get(route("crm.{$slug}.show", $record))->assertNotFound();
    $this->get(route("crm.{$slug}.edit", $record))->assertNotFound();
    $this->put(route("crm.{$slug}.update", $record), ['name' => 'Taken'])->assertNotFound();
    $this->patch(route("crm.{$slug}.active", $record))->assertNotFound();

    $fresh = $record::withoutGlobalScopes()->find($record->getKey());
    expect($fresh->name)->toBe($record->name)->and($fresh->is_active)->toBeTrue();
})->with('modules');

test('an agent owns what they create and cannot hand it to someone else', function (string $slug) {
    $agent = User::factory()->agent()->create();
    $other = User::factory()->agent()->create();
    $data = payload($slug, $agent);

    $this->actingAs($agent)->post(route("crm.{$slug}.store"), $data + ['owner_id' => $other->user_id])
        ->assertRedirect()->assertSessionHasNoErrors();

    $created = MODELS[$slug]::withoutGlobalScopes()->where('name', $data['name'])->sole();
    expect($created->owner_id)->toBe($agent->user_id)->and($created->is_active)->toBeTrue()
        ->and($other->notifications()->count())->toBe(0);
})->with('modules');

test('an admin assigns a record to an agent, who is told in the crm bell', function (string $slug) {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();

    $this->actingAs($admin)->post(route("crm.{$slug}.store"), payload($slug, $admin) + ['owner_id' => $agent->user_id])
        ->assertRedirect()->assertSessionHasNoErrors();

    $notice = $agent->crmNotifications()->sole();
    expect($notice->type)->toBe(CrmRecordAssigned::class)->and($notice->data['by'])->toBe($admin->full_name);
    expect($agent->deskNotifications()->count())->toBe(0);
})->with('modules');

test('records are deactivated, never deleted', function (string $slug) {
    $agent = User::factory()->agent()->create();
    $record = records($agent)[$slug];

    $this->actingAs($agent)->patch(route("crm.{$slug}.active", $record))->assertRedirect();
    expect($record->fresh()->is_active)->toBeFalse();
    $this->get(route("crm.{$slug}.index"))->assertDontSee($record->name);
    $this->get(route("crm.{$slug}.index", ['status' => 'inactive']))->assertSee($record->name);
})->with('modules');

test('a contact can only be put at an account the agent can see', function () {
    $agent = User::factory()->agent()->create();
    $foreign = CrmAccount::factory()->create();

    $this->actingAs($agent)->post(route('crm.contacts.store'), ['crm_account_id' => $foreign->crm_account_id, 'name' => 'Sneaky'])
        ->assertSessionHasErrors('crm_account_id');
    expect(CrmContact::withoutGlobalScopes()->where('name', 'Sneaky')->exists())->toBeFalse();
});

test('a deal contact must belong to the deals account', function () {
    $agent = User::factory()->agent()->create();
    $account = CrmAccount::factory()->ownedBy($agent)->create();
    $elsewhere = CrmContact::factory()->ownedBy($agent)->create();

    $this->actingAs($agent)->post(route('crm.deals.store'), [
        'name' => 'Mismatch', 'crm_account_id' => $account->crm_account_id, 'crm_contact_id' => $elsewhere->crm_contact_id,
        'stage' => 'qualified', 'amount' => 10,
    ])->assertSessionHasErrors('crm_contact_id');
});

test('the account page shows its contacts, deals and activities', function () {
    $agent = User::factory()->agent()->create();
    ['accounts' => $account] = records($agent);
    CrmActivity::factory()->planned('call')->create(['user_id' => $agent->user_id, 'crm_account_id' => $account->crm_account_id, 'title' => 'Intro call']);

    $this->actingAs($agent)->get(route('crm.accounts.show', $account))->assertOk()
        ->assertSee('Owned Contact')->assertSee('Owned Deal')->assertSee('Intro call');
});

test('campaign members can be added once each and their status changed', function () {
    $agent = User::factory()->agent()->create();
    ['campaigns' => $campaign, 'contacts' => $contact] = records($agent);
    $lead = CrmLead::factory()->ownedBy($agent)->create(['crm_campaign_id' => $campaign->crm_campaign_id]);
    $foreignLead = CrmLead::factory()->create();

    $this->actingAs($agent);
    $this->post(route('crm.campaigns.members.store', $campaign), ['lead_ids' => [$foreignLead->crm_lead_id]])->assertSessionHasErrors('lead_ids');
    $this->post(route('crm.campaigns.members.store', $campaign), ['lead_ids' => [$lead->crm_lead_id], 'contact_ids' => [$contact->crm_contact_id]])
        ->assertSessionHas('status', '2 members added.');
    $this->post(route('crm.campaigns.members.store', $campaign), ['lead_ids' => [$lead->crm_lead_id]])
        ->assertSessionHas('status', '0 members added.');

    $member = $campaign->members()->whereNotNull('crm_lead_id')->sole();
    $this->patch(route('crm.campaigns.members.status', [$campaign, $member->crm_campaign_member_id]), ['status' => 'responded'])->assertRedirect();
    expect($member->fresh()->status)->toBe('responded')->and($member->fresh()->responded_at)->not->toBeNull();

    $this->get(route('crm.campaigns.show', $campaign))->assertOk()->assertSee($lead->name)->assertSee('Leads from it');
});
