<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** "Call" and "Email" on the contact page: the pop-ups, sending from the app and what lands in the log. */
class ContactReachTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->contact = Contact::factory()->create(['phone' => '9800000001', 'email' => 'client@example.com']);
    }

    private function email(array $extra = []): array
    {
        return $extra + ['_modal' => 'email', 'subject' => 'Your invoice', 'message' => "Hello,\nIt is attached <today>.", 'topic' => 'query'];
    }

    public function test_the_contact_page_has_both_pop_ups_only_while_the_contact_is_active(): void
    {
        $this->actingAs($this->admin)->get(route('contacts.show', $this->contact))
            ->assertSee('data-call-log="call-log-modal"', false)->assertSee('data-modal="email-modal"', false)
            ->assertSee('Save this call')->assertSee(route('contacts.email.send', $this->contact), false);

        $this->contact->toggleActive();

        $this->get(route('contacts.show', $this->contact))
            ->assertDontSee('data-call-log="', false)->assertDontSee('Save this call')->assertDontSee('data-modal="email-modal"', false);
    }

    public function test_saving_the_call_pop_up_logs_an_outgoing_call(): void
    {
        $this->actingAs($this->admin)->post(route('contacts.interactions.store', $this->contact), [
            '_modal' => 'call-log', 'channel' => 'call', 'direction' => 'outbound', 'topic' => 'bug', 'summary' => 'Talked it through.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('interactions', ['contact_id' => $this->contact->contact_id, 'channel' => 'call', 'direction' => 'outbound', 'user_id' => $this->admin->user_id]);
    }

    public function test_an_email_is_sent_to_the_contact_and_then_logged(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();

        // An address in the request is ignored: it always goes to the contact.
        $this->actingAs($this->admin)->post(route('contacts.email.send', $this->contact), $this->email(['to' => 'other@example.com']))
            ->assertSessionHas('status', 'Email sent to client@example.com and saved in the conversation log.');

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail) => $mail->hasTo('client@example.com')
            && ! $mail->hasTo('other@example.com') && $mail->hasReplyTo($this->admin->email) && $mail->subjectLine === 'Your invoice');

        $log = Interaction::sole();
        $this->assertSame(['email', 'outbound', $this->admin->user_id], [$log->channel, $log->direction, $log->user_id]);
        $this->assertSame("Subject: Your invoice\n\nHello,\nIt is attached <today>.", str_replace("\r", '', $log->summary));
    }

    public function test_the_message_goes_out_as_plain_text_unchanged(): void
    {
        $mail = new ContactMessage('Hi', 'a < b & "c"', $this->admin);

        $mail->assertSeeInText('a < b & "c"', false);
    }

    public function test_with_the_log_mailer_the_user_and_the_log_are_told_nothing_was_delivered(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->actingAs($this->admin)->get(route('contacts.show', $this->contact))->assertSee('Test mode: mail is not set up yet');
        $this->post(route('contacts.email.send', $this->contact), $this->email())
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'NOT delivered'));

        $this->assertStringStartsWith('[Test mode, not delivered]', Interaction::sole()->summary);
    }

    public function test_a_failed_send_logs_nothing(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('connection refused'));

        // The pop-up opens again with what was typed; the log panel underneath stays empty.
        $html = $this->actingAs($this->admin)->followingRedirects()
            ->post(route('contacts.email.send', $this->contact), $this->email())
            ->assertOk()->assertSee('could not be sent, so nothing was logged')->getContent();

        $this->assertSame(0, Interaction::count());
        $this->assertMatchesRegularExpression('/<dialog id="email-modal"[^>]*data-open/', $html);
        $this->assertStringContainsString('value="Your invoice"', $html);
        $this->assertMatchesRegularExpression('/placeholder="What did you discuss\?"[^>]*><\/textarea>/', $html);
    }

    public function test_bad_input_an_inactive_contact_or_a_hidden_contact_send_nothing(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);

        $this->post(route('contacts.email.send', $this->contact), $this->email(['subject' => "Hi\r\nBcc: x@example.com"]))->assertSessionHasErrors('subject');
        $this->post(route('contacts.email.send', $this->contact), ['_modal' => 'email'])->assertSessionHasErrors(['subject', 'message', 'topic']);

        // A template field left unfilled (built here so Blade-style braces stay out of the source).
        $field = str_repeat('{', 2).'ticket_no'.str_repeat('}', 2);
        $this->post(route('contacts.email.send', $this->contact), $this->email(['subject' => "About {$field}"]))->assertSessionHasErrors('message');

        $inactive = Contact::factory()->inactive()->create();
        $this->post(route('contacts.email.send', $inactive), $this->email())->assertSessionHasErrors('message');

        // An agent with no ticket for that company does not see the contact at all.
        $this->actingAs(User::factory()->agent()->create())->post(route('contacts.email.send', $this->contact), $this->email())->assertNotFound();

        Mail::assertNothingSent();
        $this->assertSame(0, Interaction::count());
    }
}
