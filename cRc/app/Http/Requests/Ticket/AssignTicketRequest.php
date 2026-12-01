<?php

namespace App\Http\Requests\Ticket;

use App\Rules\AssignableAgent;
use Illuminate\Foundation\Http\FormRequest;

/** Assigning or reassigning a ticket (admins only, by TicketPolicy). */
class AssignTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'assigned_to' => ['required', 'integer', AssignableAgent::rule()],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
