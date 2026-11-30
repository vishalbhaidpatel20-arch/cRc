<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** A ticket's status only moves forward: open, in progress, waiting, resolved. */
class TicketStatusFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alice = User::factory()->agent()->create();
    }

    private function ticket(string $status): Ticket
    {
        return Ticket::factory()->assignedTo($this->alice)->create(['status' => $status]);
    }

    private function values(string $html, string $selectName): array
    {
        $select = Str::of($html)->match('/<select[^>]*name="'.$selectName.'"[^>]*>(.*?)<\/select>/s')->toString();
        preg_match_all('/<option value="([a-z_]+)"/', $select, $m);

        return $m[1];
    }

    private function save(Ticket $ticket, string $status)
    {
        return $this->actingAs($this->alice)->put(route('tickets.update', $ticket), [
            'topic' => 'bug', 'priority' => 'low', 'status' => $status, 'title' => 'Same title',
        ]);
    }

    public function test_the_next_statuses_are_only_the_later_ones(): void
    {
        $next = fn (string $s) => (new Ticket(['status' => $s]))->nextStatuses();

        $this->assertSame(['in_progress', 'waiting', 'resolved'], $next('open'));
        $this->assertSame(['waiting', 'resolved'], $next('in_progress'));
        $this->assertSame(['resolved'], $next('waiting'));
        $this->assertSame([], $next('resolved'));
    }

    public function test_the_dropdowns_offer_no_step_backwards(): void
    {
        $waiting = $this->ticket('waiting');

        $page = $this->actingAs($this->alice)->get(route('tickets.show', $waiting))->assertOk()->getContent();
        $this->assertSame(['resolved'], $this->values($page, 'ticket_status'));   // "Log a conversation"
        $this->assertSame(['waiting', 'resolved'], $this->values($page, 'status'));   // Edit pop-up: current and later

        $page = $this->get(route('tickets.show', $this->ticket('in_progress')))->getContent();
        $this->assertSame(['waiting', 'resolved'], $this->values($page, 'ticket_status'));
    }

    public function test_the_contact_page_tells_each_tickets_next_statuses_and_never_offers_open(): void
    {
        $ticket = $this->ticket('waiting');

        $page = $this->actingAs($this->alice)->get(route('contacts.show', $ticket->contact_id))->assertOk()->getContent();

        $this->assertStringContainsString('data-status="Waiting" data-next="resolved"', $page);
        $this->assertNotContains('open', $this->values($page, 'ticket_status'));
    }

    public function test_the_edit_form_refuses_to_go_back_but_accepts_forward_or_unchanged(): void
    {
        $ticket = $this->ticket('waiting');

        foreach (['open', 'in_progress'] as $back) {
            $this->save($ticket, $back)->assertSessionHasErrors(['status' => 'The status can only move forward from Waiting.']);
        }
        $this->assertSame('waiting', $ticket->fresh()->status);

        $this->save($ticket, 'waiting')->assertSessionHasNoErrors();
        $this->save($ticket, 'resolved')->assertSessionHasNoErrors();
        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->save($ticket->fresh(), 'open')->assertSessionHasErrors('status');   // no reopening
    }

    public function test_the_log_form_refuses_to_go_back_and_logs_nothing(): void
    {
        $ticket = $this->ticket('waiting');
        $log = ['channel' => 'call', 'direction' => 'inbound', 'topic' => 'bug', 'summary' => 'Chat', 'contact_id' => $ticket->contact_id, 'ticket_status' => 'open'];

        $this->actingAs($this->alice)->post(route('tickets.interactions.store', $ticket), $log)->assertSessionHasErrors('ticket_status');
        $this->post(route('contacts.interactions.store', Contact::find($ticket->contact_id)), $log + ['ticket_id' => $ticket->ticket_id])
            ->assertSessionHasErrors('ticket_status');

        $this->assertSame('waiting', $ticket->fresh()->status);
        $this->assertDatabaseCount('interactions', 0);
    }
}
