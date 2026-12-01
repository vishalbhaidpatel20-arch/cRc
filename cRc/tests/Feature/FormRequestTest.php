<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Validation lives in app/Http/Requests; these guard that, and the order of permission and validation. */
class FormRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_controller_validates_inline(): void
    {
        foreach (File::allFiles(app_path('Http/Controllers')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/->validate\(|Validator::make\(/', $file->getContents(),
                $file->getFilename().' should use a Form Request from app/Http/Requests');
        }
    }

    public function test_someone_elses_calendar_plan_is_a_404_even_with_bad_input(): void
    {
        $owner = User::factory()->agent()->create();
        $plan = CalendarEvent::create(['user_id' => $owner->user_id, 'title' => 'Mine', 'start_at' => now()->utc()->addDay(), 'status' => 'planned']);

        $this->actingAs(User::factory()->admin()->create())->put(route('calendar.events.update', $plan), [])->assertNotFound();
        $this->assertSame('Mine', $plan->fresh()->title);
    }

    public function test_permission_comes_before_validation_for_tickets(): void
    {
        $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();
        $other = User::factory()->agent()->create();

        // Not their ticket: it does not exist for them, whatever they send.
        $this->actingAs($other)->put(route('tickets.update', $ticket), [])->assertNotFound();
        $this->post(route('tickets.interactions.store', $ticket), [])->assertNotFound();
        $this->post(route('tickets.assign', $ticket), [])->assertNotFound();
        // Assigning is for admins only: even the agent holding it is refused (403), not told about missing fields.
        $this->actingAs(User::find($ticket->assigned_to))->post(route('tickets.assign', $ticket), [])->assertForbidden();
    }

    public function test_an_inactive_contact_is_refused_before_the_other_fields(): void
    {
        $contact = Contact::factory()->inactive()->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('contacts.interactions.store', $contact), [])
            ->assertSessionHasErrors(['summary' => 'This contact is inactive.'])
            ->assertSessionDoesntHaveErrors(['topic', 'channel']);
    }

    public function test_only_an_active_agent_can_be_given_a_ticket(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $ticket = Ticket::factory()->unassigned()->create();

        foreach ([User::factory()->admin()->create(), User::factory()->agent()->create(['is_active' => false])] as $wrong) {
            $this->post(route('tickets.assign', $ticket), ['assigned_to' => $wrong->user_id])->assertSessionHasErrors('assigned_to');
        }
        $this->assertNull($ticket->fresh()->assigned_to);
    }
}
