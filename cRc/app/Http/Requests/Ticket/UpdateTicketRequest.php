<?php

namespace App\Http\Requests\Ticket;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Editing a ticket. Company, contact and assignee are deliberately not editable here. */
class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('ticket'));
    }

    public function rules(): array
    {
        $ticket = $this->route('ticket');

        return [
            'topic' => ['required', Rule::in(Ticket::TOPICS)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            // The status only moves forward: the current one, or one after it.
            'status' => ['required', Rule::in([$ticket->status, ...$ticket->nextStatuses()])],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return ['status.in' => 'The status can only move forward from '.Ticket::statusLabel($this->route('ticket')->status).'.'];
    }
}
