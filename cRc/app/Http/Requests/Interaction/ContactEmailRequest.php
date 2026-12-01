<?php

namespace App\Http\Requests\Interaction;

use App\Models\Interaction;
use App\Models\Ticket;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/** Writing an email to a contact from their page. The address is never taken from the request. */
class ContactEmailRequest extends FormRequest
{
    private ?Ticket $ticket = null;

    protected function prepareForValidation(): void
    {
        if (! $this->route('contact')->is_active) {
            throw ValidationException::withMessages(['message' => 'This contact is inactive.']);
        }
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'],
            // The log keeps "subject + message" and is limited to 5000 characters.
            'message' => ['required', 'string', 'max:4500'],
            'topic' => ['required', Rule::in(Interaction::TOPICS)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // A template field that could not be filled (no ticket, say) must not reach the client as it is.
            if ($validator->errors()->isEmpty() && preg_match('/\{\{\s*\w+\s*\}\}/', $this->input('subject')."\n".$this->input('message'), $left)) {
                $validator->errors()->add('message', "Replace {$left[0]} with the real value before sending.");

                return;
            }

            if ($validator->errors()->isNotEmpty() || ! $this->filled('ticket_id')) {
                return;
            }

            // Through the Ticket model, so an agent can only link a ticket they can see.
            $this->ticket = app(TicketRepository::class)->findForCompany($this->route('contact')->company_id, $this->input('ticket_id'));

            if (! $this->ticket) {
                $validator->errors()->add('ticket_id', 'Choose one of your tickets for this contact\'s company.');
            }
        }];
    }

    /** The linked ticket, or null. */
    public function ticket(): ?Ticket
    {
        return $this->ticket;
    }
}
