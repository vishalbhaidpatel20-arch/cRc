<?php

use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\File;

test('no controller validates inline', function () {
    foreach (File::allFiles(app_path('Http/Controllers')) as $file) {
        $this->assertDoesNotMatchRegularExpression('/->validate\(|Validator::make\(/', $file->getContents(),
            $file->getFilename().' should use a Form Request from app/Http/Requests');
    }
});

test('someone elses calendar plan is a 404 even with bad input', function () {
    $owner = User::factory()->agent()->create();
    $plan = CalendarEvent::create(['user_id' => $owner->user_id, 'title' => 'Mine', 'start_at' => now()->utc()->addDay(), 'status' => 'planned']);

    $this->actingAs(User::factory()->admin()->create())->put(route('calendar.events.update', $plan), [])->assertNotFound();
    expect($plan->fresh()->title)->toBe('Mine');
});

test('permission comes before validation for tickets', function () {
    $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();
    $other = User::factory()->agent()->create();

    // Not their ticket: it does not exist for them, whatever they send.
    $this->actingAs($other)->put(route('tickets.update', $ticket), [])->assertNotFound();
    $this->post(route('tickets.interactions.store', $ticket), [])->assertNotFound();
    $this->post(route('tickets.assign', $ticket), [])->assertNotFound();

    // Assigning is for admins only: even the agent holding it is refused (403), not told about missing fields.
    $this->actingAs(User::find($ticket->assigned_to))->post(route('tickets.assign', $ticket), [])->assertForbidden();
});

test('an inactive contact is refused before the other fields', function () {
    $contact = Contact::factory()->inactive()->create();

    $this->actingAs(User::factory()->admin()->create())->post(route('contacts.interactions.store', $contact), [])
        ->assertSessionHasErrors(['summary' => 'This contact is inactive.'])
        ->assertSessionDoesntHaveErrors(['topic', 'channel']);
});

test('only an active agent can be given a ticket', function () {
    $this->actingAs(User::factory()->admin()->create());
    $ticket = Ticket::factory()->unassigned()->create();

    foreach ([User::factory()->admin()->create(), User::factory()->agent()->create(['is_active' => false])] as $wrong) {
        $this->post(route('tickets.assign', $ticket), ['assigned_to' => $wrong->user_id])->assertSessionHasErrors('assigned_to');
    }
    expect($ticket->fresh()->assigned_to)->toBeNull();
});
