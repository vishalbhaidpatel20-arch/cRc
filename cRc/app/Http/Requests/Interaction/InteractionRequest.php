<?php

namespace App\Http\Requests\Interaction;

use App\Models\Interaction;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The "Log a conversation" fields, shared by the ticket page and the contact page. */
abstract class InteractionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'topic' => ['required', Rule::in(Interaction::TOPICS)],
            'channel' => ['required', Rule::in(Interaction::CHANNELS)],
            'direction' => ['required', Rule::in(Interaction::DIRECTIONS)],
            'summary' => ['required', 'string', 'max:5000'],
            'interaction_at' => ['nullable', 'date', 'before_or_equal:now'],
            // Empty = keep the ticket's status as it is.
            'ticket_status' => ['nullable', Rule::in(Ticket::STATUSES)],
        ];
    }

    /**
     * The status changed with a log follows the ticket Edit form's rules: allowed for admins and the agent holding the
     * ticket (403 otherwise), and only forward.
     */
    protected function checkStatusChange(Validator $validator, Ticket $ticket): void
    {
        $status = $this->input('ticket_status');

        if (! $status) {
            return;
        }

        abort_unless($this->user()->can('update', $ticket), 403);

        if (! $ticket->canMoveTo($status)) {
            $validator->errors()->add('ticket_status', 'The status can only move forward from '.Ticket::statusLabel($ticket->status).'.');
        }
    }
}
