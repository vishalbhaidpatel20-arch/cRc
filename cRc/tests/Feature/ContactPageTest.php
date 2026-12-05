<?php

namespace Tests\Feature\ContactPageTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\ContactProfile;
use App\Models\Interaction;
use App\Models\MessageTemplate;
use App\Models\ProductModule;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->alice = User::factory()->agent()->create(['full_name' => 'Alice Agent']);
    $this->bob = User::factory()->agent()->create(['full_name' => 'Bob Agent']);
    $this->agentsWorkAtEveryNewContact($this->alice, $this->bob);
    // these tests are about the page, not access
});

function logPayload(array $over = []): array
{
    return array_merge(['topic' => 'query', 'channel' => 'call', 'direction' => 'inbound', 'summary' => 'Talked about invoices.'], $over);
}

test('page shows avatar details main contact and modules', function () {
    $contact = Contact::factory()->create([
        'full_name' => 'Rohan Shah', 'position' => 'Operations manager', 'is_primary' => true,
        'business_name' => 'Apex Retail Pune', 'department' => 'Operations', 'product_role' => 'decision_maker',
        'preferred_channel' => 'whatsapp', 'phone' => '9800000210', 'whatsapp_no' => '9800000210',
    ]);
    ContactProfile::create(['contact_id' => $contact->contact_id, 'preferred_time' => '10am to 1pm']);
    $billing = ProductModule::create(['name' => 'Billing']);
    $reports = ProductModule::create(['name' => 'Reports']);
    ProductModule::create(['name' => 'Unused']);
    $contact->modules()->attach([$billing->module_id, $reports->module_id]);

    $page = $this->actingAs($this->alice)->get(route('contacts.show', $contact))->assertOk()
        ->assertSee('>RS<', false)
        ->assertSee('Rohan Shah')->assertSee('Operations manager')
        ->assertSee('Main contact')
        ->assertSee('Apex Retail Pune')->assertSee('Decision maker')
        ->assertSee('Same as phone')
        ->assertSee('WhatsApp, 10am to 1pm')
        ->assertSee('Uses these modules')->assertSee('Billing')->assertSee('Reports');

    // The sidebar lists every module, so "only this contact's modules" is checked on the page content.
    $this->assertStringNotContainsString('Unused', Str::between($page->getContent(), '<main>', '</main>'));
});

test('initials', function () {
    expect((new Contact(['full_name' => 'Rohan Shah']))->initials())->toBe('RS');
    expect((new Contact(['full_name' => 'madonna']))->initials())->toBe('M');
    expect((new Contact(['full_name' => '  anna   bell   cole ']))->initials())->toBe('AB');
    expect((new Contact(['full_name' => '']))->initials())->toBe('?');
});

test('page without profile or modules still renders', function () {
    $contact = Contact::factory()->create(['preferred_channel' => 'email', 'whatsapp_no' => null]);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))->assertOk()
        ->assertSee('None recorded')->assertSee('Email')->assertDontSee('Main contact');
});

test('log form comes before the history and both are present', function () {
    $contact = Contact::factory()->create();
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'user_id' => $this->alice->user_id, 'summary' => 'An earlier chat']);

    $html = $this->actingAs($this->alice)->get(route('contacts.show', $contact))->getContent();

    expect(strpos($html, 'Log a conversation'))->toBeLessThan(strpos($html, 'Conversation history'));
    $this->assertStringContainsString('1 conversation<', str_replace(['</span>'], '<', $html));
    $this->assertStringContainsString('An earlier chat', $html);
    $this->assertStringContainsString('placeholder="What did you discuss?"', $html);
    $this->assertStringContainsString('Insert message template...', $html);
    $this->assertStringNotContainsString('follow_up_on', $html);
    $this->assertStringContainsString('Save log', $html);
});

test('history shows the count and links to the full log when long', function () {
    $contact = Contact::factory()->create(['full_name' => 'Busy Bee']);
    Interaction::factory()->count(17)->create(['contact_id' => $contact->contact_id, 'user_id' => $this->alice->user_id]);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertSee('17 conversations')->assertSee('See all 17 conversations with Busy Bee');
});

test('history row labels', function () {
    $contact = Contact::factory()->create();
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'user_id' => $this->alice->user_id, 'channel' => 'whatsapp', 'direction' => 'inbound', 'topic' => 'bug', 'summary' => 'WA row', 'interaction_at' => now()->subDay()->setTime(10, 45)]);
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'user_id' => $this->alice->user_id, 'channel' => 'meeting', 'direction' => 'outbound', 'topic' => 'customization', 'summary' => 'Meeting row', 'interaction_at' => now()->subDays(20)]);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertSee('WhatsApp, inbound')->assertSee('Meeting, outbound')
        ->assertSee('Yesterday, 10:45')->assertSee('Bug')->assertSee('Customization');
});

test('when label formats', function () {
    $at = fn ($t) => (new Interaction)->forceFill(['interaction_at' => $t])->whenLabel();

    expect($at(now()->setTime(9, 5)))->toBe('Today, 09:05');
    expect($at(now()->subDay()->setTime(23, 59)))->toBe('Yesterday, 23:59');
    expect($at(now()->subYears(2)))->toBe(now()->subYears(2)->format('j M Y'));
});

test('channel labels', function () {
    expect(Interaction::channelLabel('whatsapp'))->toBe('WhatsApp');
    expect(Interaction::channelLabel('call'))->toBe('Call');
    expect(Interaction::channelLabel('email'))->toBe('Email');
    expect(Interaction::channelLabel('meeting'))->toBe('Meeting');
});

test('every template is embedded filled in for the picker', function () {
    $contact = Contact::factory()->create(['full_name' => 'Pat Picker']);
    MessageTemplate::factory()->create(['name' => 'Hello tpl', 'body' => 'Dear {{name}}, welcome.', 'subject' => 'Hi {{name}}']);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertSee('data-body="Dear Pat Picker, welcome."', false)
        ->assertSee('data-subject="Hi Pat Picker"', false)
        ->assertSee('id="tpl-picker"', false);
});

test('the page is read only for agents but admins get edit buttons', function () {
    $contact = Contact::factory()->create();

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertDontSee('Edit contact')->assertDontSee('Deactivate')->assertSee('+ New ticket');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin)->get(route('contacts.show', $contact))
        ->assertSee('Edit contact')->assertSee('Deactivate');
});

test('inactive contact hides the log form but keeps the history', function () {
    $contact = Contact::factory()->inactive()->create();
    Interaction::factory()->create(['contact_id' => $contact->contact_id, 'user_id' => $this->alice->user_id, 'summary' => 'Old chat kept']);

    $this->actingAs($this->alice)->get(route('contacts.show', $contact))
        ->assertDontSee('Log a conversation')->assertSee('Old chat kept')->assertSee('Inactive');
});

test('admin manages modules and agents cannot', function () {
    $m = ProductModule::create(['name' => 'Billing']);

    $this->actingAs($this->alice);
    $this->get(route('admin.modules.index'))->assertForbidden();
    $this->post(route('admin.modules.store'), ['name' => 'Hack'])->assertForbidden();
    $this->put(route('admin.modules.update', $m), ['name' => 'Hacked'])->assertForbidden();
    $this->assertDatabaseMissing('product_modules', ['name' => 'Hack']);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin);
    $this->get(route('admin.modules.index'))->assertOk()->assertSee('Billing');
    $this->post(route('admin.modules.store'), ['name' => 'Reports', 'description' => 'All reports'])->assertRedirect(route('admin.modules.index'));
    $this->put(route('admin.modules.update', $m), ['name' => 'Invoicing'])->assertSessionHasNoErrors();
    expect($m->fresh()->name)->toBe('Invoicing');
    $this->delete("/admin/modules/{$m->module_id}")->assertStatus(405);
});

test('module names are validated and unique', function () {
    ProductModule::create(['name' => 'Billing']);
    $other = ProductModule::create(['name' => 'Reports']);
    $this->actingAs($this->admin);

    $this->post(route('admin.modules.store'), ['name' => 'Billing'])->assertSessionHasErrors('name');
    $this->post(route('admin.modules.store'), ['name' => ''])->assertSessionHasErrors('name');
    $this->post(route('admin.modules.store'), ['name' => str_repeat('x', 101)])->assertSessionHasErrors('name');
    $this->put(route('admin.modules.update', $other), ['name' => 'Billing'])->assertSessionHasErrors('name');
    $this->put(route('admin.modules.update', $other), ['name' => 'Reports'])->assertSessionHasNoErrors();
});

test('admin sets a contacts modules and best time when editing', function () {
    $contact = Contact::factory()->create();
    $a = ProductModule::create(['name' => 'Module 1']);
    $b = ProductModule::create(['name' => 'Module 2']);
    $payload = [
        'company_id' => $contact->company_id, 'full_name' => $contact->full_name, 'email' => $contact->email,
        'product_role' => 'end_user', 'preferred_channel' => 'whatsapp',
    ];
    $this->actingAs($this->admin);

    $this->get(route('contacts.edit', $contact))->assertOk()->assertSee('Module 1')->assertSee('Best time to reach');

    $this->put(route('contacts.update', $contact), $payload + ['modules' => [$a->module_id, $b->module_id], 'preferred_time' => 'Mornings'])
        ->assertSessionHasNoErrors();
    expect($contact->modules()->pluck('product_modules.module_id')->all())->toEqualCanonicalizing([$a->module_id, $b->module_id]);
    expect($contact->profile()->first()->preferred_time)->toBe('Mornings');

    $this->put(route('contacts.update', $contact), $payload + ['modules' => [$a->module_id], 'preferred_time' => ''])
        ->assertSessionHasNoErrors();
    expect($contact->modules()->pluck('product_modules.module_id')->all())->toBe([$a->module_id]);
    expect($contact->profile()->first()->preferred_time)->toBeNull();

    $this->put(route('contacts.update', $contact), $payload)->assertSessionHasNoErrors();
    expect($contact->modules()->count())->toBe(0, 'unticking every module clears them');
});

test('creating a contact can set modules and rejects unknown ones', function () {
    $company = Company::factory()->create();
    $a = ProductModule::create(['name' => 'Module 1']);
    $payload = ['company_id' => $company->company_id, 'full_name' => 'New Person', 'email' => 'new.person@example.com', 'product_role' => 'end_user', 'preferred_channel' => 'call'];
    $this->actingAs($this->admin);

    $this->post(route('contacts.store'), $payload + ['modules' => [99999]])->assertSessionHasErrors('modules.0');
    $this->assertDatabaseMissing('contacts', ['email' => 'new.person@example.com']);

    $this->post(route('contacts.store'), $payload + ['modules' => [$a->module_id]])->assertSessionHasNoErrors();
    expect(Contact::where('email', 'new.person@example.com')->firstOrFail()->modules()->count())->toBe(1);
});

test('agents cannot change modules through the contact routes', function () {
    $contact = Contact::factory()->create();
    $a = ProductModule::create(['name' => 'Module 1']);

    $this->actingAs($this->alice)->put(route('contacts.update', $contact), [
        'company_id' => $contact->company_id, 'full_name' => 'X', 'email' => 'x@example.com',
        'product_role' => 'end_user', 'preferred_channel' => 'call', 'modules' => [$a->module_id],
    ])->assertForbidden();

    expect($contact->modules()->count())->toBe(0);
});
