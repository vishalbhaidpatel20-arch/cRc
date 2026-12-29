<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;

/** A plain-text email written on a contact page. From the app's address; replies go to the person who wrote it. */
class ContactMessage extends Mailable
{
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $body,
        public readonly User $sender,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->sender->email, $this->sender->full_name)],
            subject: $this->subjectLine,
        );
    }

    /** Mark the text as already rendered so Laravel never treats the message as a view name. */
    public function build(): static
    {
        return $this->text(new HtmlString($this->body));
    }
}
