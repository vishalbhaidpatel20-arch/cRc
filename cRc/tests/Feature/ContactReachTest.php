<?php

namespace Tests\Feature\ContactReachTest;

use App\Mail\ContactMessage;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->contact = Contact::factory()->create(['phone' => '9800000001', 'email' => 'client@example.com']);
});

function email(array $extra = []): array
{
    return $extra + ['_modal' => 'email', 'subject' => 'Your invoice', 'message' => "Hello,\nIt is attached <today>.", 'topic' => 'query'];
}

test('the contact page has both pop ups only while the contact is active', function () {
    $this->actingAs($this->admin)->get(route('contacts.show', $this->contact))
        ->assertSee('data-call-log="call-log-modal"', false)->assertSee('data-modal="email-modal"', false)
        ->assertSee('Save this call')->assertSee(route('contacts.email.send', $this->contact), false);

    $this->contact->toggleActive();

    $this->get(route('contacts.show', $this->contact))
        ->assertDontSee('data-call-log="', false)->assertDontSee('Save this call')->assertDontSee('data-modal="email-modal"', false);
});

test('saving the call pop up logs an outgoing call', function () {
    $this->actingAs($this->admin)->post(route('contacts.interactions.store', $this->contact), [
        '_modal' => 'call-log', 'channel' => 'call', 'direction' => 'outbound', 'topic' => 'bug', 'summary' => 'Talked it through.',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('interactions', ['contact_id' => $this->contact->contact_id, 'channel' => 'call', 'direction' => 'outbound', 'user_id' => $this->admin->user_id]);
});

test('an email is sent to the contact and then logged', function () {
    config(['mail.default' => 'smtp']);
    Mail::fake();

    // An address in the request is ignored: it always goes to the contact.
    $this->actingAs($this->admin)->post(route('contacts.email.send', $this->contact), email(['to' => 'other@example.com']))
        ->assertSessionHas('status', 'Email sent to client@example.com and saved in the conversation log.');

    Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail) => $mail->hasTo('client@example.com')
        && ! $mail->hasTo('other@example.com') && $mail->hasReplyTo($this->admin->email) && $mail->subjectLine === 'Your invoice');

    $log = Interaction::sole();
    expect([$log->channel, $log->direction, $log->user_id])->toBe(['email', 'outbound', $this->admin->user_id]);
    expect(str_replace("\r", '', $log->summary))->toBe("Subject: Your invoice\n\nHello,\nIt is attached <today>.");
});

test('the message goes out as plain text unchanged', function () {
    $body = "Hello,\na < b & \"c\"\n{{ untouched }}";
    $mail = new ContactMessage('Hi', $body, $this->admin);

    $mail->assertSeeInText($body, false);
    $message = Mail::mailer('array')->to('recipient@example.test')->send($mail)->getOriginalMessage();
    expect($message->getTextBody())->toBe($body)
        ->and($message->getHtmlBody())->toBeNull();
});

test('with the log mailer the user and the log are told nothing was delivered', function () {
    config(['mail.default' => 'log']);
    Mail::fake();

    $this->actingAs($this->admin)->get(route('contacts.show', $this->contact))->assertSee('Test mode: mail is not set up yet');
    $this->post(route('contacts.email.send', $this->contact), email())
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'NOT delivered'));

    expect(Interaction::sole()->summary)->toStartWith('[Test mode, not delivered]');
});

test('a failed send logs nothing', function () {
    config(['mail.default' => 'smtp']);
    Mail::shouldReceive('to')->andThrow(new \RuntimeException('connection refused'));

    // The pop-up opens again with what was typed; the log panel underneath stays empty.
    $html = $this->actingAs($this->admin)->followingRedirects()
        ->post(route('contacts.email.send', $this->contact), email())
        ->assertOk()->assertSee('could not be sent, so nothing was logged')->getContent();

    expect(Interaction::count())->toBe(0);
    expect($html)->toMatch('/<dialog id="email-modal"[^>]*data-open/');
    $this->assertStringContainsString('value="Your invoice"', $html);
    expect($html)->toMatch('/placeholder="What did you discuss\?"[^>]*><\/textarea>/');
});

test('bad input an inactive contact or a hidden contact send nothing', function () {
    Mail::fake();
    $this->actingAs($this->admin);

    $this->post(route('contacts.email.send', $this->contact), email(['subject' => "Hi\r\nBcc: x@example.com"]))->assertSessionHasErrors('subject');
    $this->post(route('contacts.email.send', $this->contact), ['_modal' => 'email'])->assertSessionHasErrors(['subject', 'message', 'topic']);

    // A template field left unfilled (built here so Blade-style braces stay out of the source).
    $field = str_repeat('{', 2).'ticket_no'.str_repeat('}', 2);
    $this->post(route('contacts.email.send', $this->contact), email(['subject' => "About {$field}"]))->assertSessionHasErrors('message');

    $inactive = Contact::factory()->inactive()->create();
    $this->post(route('contacts.email.send', $inactive), email())->assertSessionHasErrors('message');

    // An agent with no ticket for that company does not see the contact at all.
    $this->actingAs(User::factory()->agent()->create())->post(route('contacts.email.send', $this->contact), email())->assertNotFound();

    Mail::assertNothingSent();
    expect(Interaction::count())->toBe(0);
});
