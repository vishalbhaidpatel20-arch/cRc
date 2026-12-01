<?php

namespace App\Http\Requests\Interaction;

use App\Models\Contact;
use Illuminate\Validation\Validator;

/** Logging a conversation from a ticket page: the ticket is fixed, the contact must be from its company. */
class TicketInteractionRequest extends InteractionRequest
{
    private ?Contact $contact = null;

    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('ticket'));
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ticket = $this->route('ticket');
            $this->contact = Contact::where('company_id', $ticket->company_id)->active()->find($this->input('contact_id'));

            if (! $this->contact) {
                $validator->errors()->add('contact_id', 'Choose an active contact from this ticket\'s company.');

                return;
            }

            $this->checkStatusChange($validator, $ticket);
        }];
    }

    public function contact(): Contact
    {
        return $this->contact;
    }
}
