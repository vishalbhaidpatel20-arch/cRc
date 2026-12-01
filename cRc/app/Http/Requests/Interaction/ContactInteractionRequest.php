<?php

namespace App\Http\Requests\Interaction;

use App\Models\Ticket;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/** Logging a conversation from a contact page: linking a ticket is optional. */
class ContactInteractionRequest extends InteractionRequest
{
    private ?Ticket $ticket = null;

    /** An inactive contact is refused first, before the other fields are looked at. */
    protected function prepareForValidation(): void
    {
        if (! $this->route('contact')->is_active) {
            throw ValidationException::withMessages(['summary' => 'This contact is inactive.']);
        }
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('ticket_id')) {
                // Looked up through the Ticket model on purpose, so the visibility scope applies:
                // an agent cannot link a conversation to a ticket they cannot see.
                $this->ticket = app(TicketRepository::class)->findForCompany($this->route('contact')->company_id, $this->input('ticket_id'));

                if (! $this->ticket) {
                    $validator->errors()->add('ticket_id', 'Choose one of your tickets for this contact\'s company.');

                    return;
                }
            }

            if ($this->ticket) {
                $this->checkStatusChange($validator, $this->ticket);
            } elseif ($this->input('ticket_status')) {
                $validator->errors()->add('ticket_status', 'Pick the ticket under "About ticket" to change its status.');
            }
        }];
    }

    /** The linked ticket, or null. */
    public function ticket(): ?Ticket
    {
        return $this->ticket;
    }
}
