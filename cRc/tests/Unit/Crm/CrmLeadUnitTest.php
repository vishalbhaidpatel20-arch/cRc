<?php

use App\Models\CrmLead;
use App\Models\CrmSource;
use App\Models\User;
use App\Policies\CrmLeadPolicy;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\EloquentCrmLeadRepository;

test('the lead repository is bound to its eloquent class', function () {
    expect(app(CrmLeadRepository::class))->toBeInstanceOf(EloquentCrmLeadRepository::class);
});

test('lead statuses only move forward', function () {
    $lead = new CrmLead(['status' => 'contacted']);

    expect($lead->nextStatuses())->toBe(['qualified', 'lost']);
    expect($lead->canMoveTo('contacted'))->toBeTrue()->and($lead->canMoveTo('lost'))->toBeTrue()->and($lead->canMoveTo('new'))->toBeFalse();
    expect((new CrmLead(['status' => 'lost']))->nextStatuses())->toBe([])->and((new CrmLead(['status' => 'lost']))->isClosed())->toBeTrue();
    expect(CrmLead::statusLabel('qualified'))->toBe('Qualified');
});

test('the owner scope filters agents only and nobody signed in is unfiltered', function () {
    $agent = User::factory()->agent()->create();
    CrmLead::factory()->ownedBy($agent)->create();
    CrmLead::factory()->count(2)->create();

    expect(CrmLead::count())->toBe(3);   // nobody signed in (console, queue)

    test()->actingAs($agent);
    expect(CrmLead::count())->toBe(1);

    test()->actingAs(User::factory()->admin()->create());
    expect(CrmLead::count())->toBe(3);
});

test('the lead policy lets the owner and admins in, and a lost lead is read only', function () {
    $policy = new CrmLeadPolicy;
    $owner = User::factory()->agent()->create();
    $stranger = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();
    $lead = CrmLead::factory()->ownedBy($owner)->create();

    expect($policy->view($owner, $lead))->toBeTrue()->and($policy->view($admin, $lead))->toBeTrue()->and($policy->view($stranger, $lead))->toBeFalse();
    expect($policy->update($owner, $lead))->toBeTrue();
    expect($policy->reassign($owner, $lead))->toBeFalse()->and($policy->reassign($admin, $lead))->toBeTrue();

    $lost = CrmLead::factory()->ownedBy($owner)->status('lost')->create();
    expect($policy->update($owner, $lost))->toBeFalse()->and($policy->toggle($owner, $lost))->toBeTrue();
});

test('lead listing searches filters and puts the newest first', function () {
    $repo = app(CrmLeadRepository::class);
    $source = CrmSource::factory()->create();
    $owner = User::factory()->create();
    $old = CrmLead::factory()->ownedBy($owner)->create(['name' => 'Older Zzqx', 'created_at' => now()->subDay(), 'crm_source_id' => $source->crm_source_id]);
    $new = CrmLead::factory()->create(['name' => 'Newer', 'status' => 'qualified']);
    CrmLead::factory()->inactive()->create(['name' => 'Switched Off']);

    expect($repo->listing(null, null, null, null, 'active', 20)->pluck('crm_lead_id')->all())->toBe([$new->crm_lead_id, $old->crm_lead_id]);
    expect($repo->listing(null, null, null, null, 'inactive', 20)->pluck('name')->all())->toBe(['Switched Off']);
    expect($repo->listing(null, null, null, null, 'all', 20))->toHaveCount(3);
    expect($repo->listing('Zzqx', null, null, null, 'all', 20)->pluck('name')->all())->toBe(['Older Zzqx']);
    expect($repo->listing(null, 'qualified', null, null, 'all', 20)->pluck('name')->all())->toBe(['Newer']);
    expect($repo->listing(null, null, $source->crm_source_id, null, 'all', 20)->pluck('name')->all())->toBe(['Older Zzqx']);
    expect($repo->listing(null, null, null, $owner->user_id, 'all', 20)->pluck('name')->all())->toBe(['Older Zzqx']);
});

test('sources list the active ones plus the leads own and owners hide removed agents', function () {
    $repo = app(CrmLeadRepository::class);
    $off = CrmSource::factory()->inactive()->create(['name' => 'Retired source']);

    expect($repo->sources()->pluck('name')->all())->not->toContain('Retired source');
    expect($repo->sources($off->crm_source_id)->pluck('name'))->toContain('Retired source');
    expect($repo->sources()->pluck('name'))->toContain('Website');   // seeded by the migration

    $gone = User::factory()->agent()->create(['full_name' => 'Gone Agent']);
    $gone->delete();
    User::factory()->agent()->inactive()->create(['full_name' => 'Inactive Agent']);
    $names = $repo->owners()->pluck('full_name')->all();
    expect($names)->not->toContain('Gone Agent')->and($names)->not->toContain('Inactive Agent');
});

test('lead listing sorts only by whitelisted columns', function () {
    $repo = app(CrmLeadRepository::class);
    CrmLead::factory()->create(['name' => 'Low', 'score' => 5, 'status' => 'qualified']);
    CrmLead::factory()->create(['name' => 'High', 'score' => 95, 'status' => 'new']);

    expect($repo->listing(null, null, null, null, 'all', 20, 'score', 'asc')->pluck('name')->all())->toBe(['Low', 'High']);
    expect($repo->listing(null, null, null, null, 'all', 20, 'status', 'asc')->pluck('name')->all())->toBe(['High', 'Low']);   // pipeline order
    expect($repo->listing(null, null, null, null, 'all', 20, 'email; DROP TABLE x', 'asc')->pluck('name')->all())->toBe(['High', 'Low']);   // ignored: newest first
});

test('the owner report groups active leads per owner and the activity log is append only', function () {
    $owner = User::factory()->create(['full_name' => 'Rep One']);
    $lead = CrmLead::factory()->ownedBy($owner)->status('lost')->create();
    CrmLead::factory()->ownedBy($owner)->inactive()->create();
    $activities = app(CrmActivityRepository::class);

    $first = $activities->log($lead, $owner, ['kind' => 'call', 'body' => 'First', 'occurred_at' => now()->utc()->subHour()]);
    $activities->log($lead, $owner, ['kind' => 'note', 'body' => 'Second']);

    expect($activities->forLead($lead)->pluck('body')->all())->toBe(['Second', 'First']);   // newest first
    expect($first->user_id)->toBe($owner->user_id);
    expect(method_exists($activities, 'update'))->toBeFalse()->and(method_exists($activities, 'delete'))->toBeFalse();

    $row = app(CrmLeadRepository::class)->ownerReport()->sole();
    expect($row->owner_name)->toBe('Rep One')->and($row->total)->toBe(1)->and($row->lost)->toBe(1)->and($row->activities)->toBe(2);
});
