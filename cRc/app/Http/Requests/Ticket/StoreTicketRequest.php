<?php

namespace App\Http\Requests\Ticket;

use App\Models\Contact;
use App\Models\Ticket;
use App\Rules\AssignableAgent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Opening a new ticket. */
class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    public function rules(): array
    {
        return [
            'contact_id' => ['required', 'integer', Rule::exists('contacts', 'contact_id')->where('is_active', 1)],
            'topic' => ['required', Rule::in(Ticket::TOPICS)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer', AssignableAgent::rule()],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // Rule::exists ignores the Contact scope: an agent may only open a ticket for a contact they can see
            // (a company of one of their tickets). Checked through the model so the scope applies.
            if ($validator->errors()->isEmpty() && $this->user()->isAgent() && ! Contact::whereKey($this->input('contact_id'))->exists()) {
                $validator->errors()->add('contact_id', 'Choose a contact from a company you work with.');
            }
        }];
    }
}
