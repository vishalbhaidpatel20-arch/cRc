<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creating and editing a CRM deal. A new deal starts in an open stage; an edit may only move the stage forward; won and
 * lost are final (the policy then makes the deal read-only) and lost needs a reason. The account (and contact, which must
 * belong to it) must be ones the user can see.
 */
class DealRequest extends CrmRecordRequest
{
    protected function modelClass(): string
    {
        return CrmDeal::class;
    }

    protected function routeKey(): string
    {
        return 'deal';
    }

    protected function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'crm_account_id' => ['required', 'integer'],
            'crm_contact_id' => ['nullable', 'integer'],
            'stage' => ['required', Rule::in($this->record() ? CrmDeal::STAGES : CrmDeal::OPEN_STAGES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'chance' => ['nullable', 'integer', 'between:0,100'],
            'expected_close' => ['nullable', 'date'],
            'lost_reason' => ['nullable', 'string', 'max:255', 'required_if:stage,lost'],
        ];
    }

    protected function check(Validator $validator): void
    {
        $deal = $this->record();

        if (! $this->pickable(CrmAccount::class, $this->input('crm_account_id'), $deal?->crm_account_id)) {
            $validator->errors()->add('crm_account_id', 'Choose one of your active accounts.');
        }

        $contactId = $this->input('crm_contact_id');
        if ($contactId) {
            $contact = CrmContact::query()->whereKey((int) $contactId)->first(['crm_contact_id', 'crm_account_id', 'is_active']);
            if (! $contact || (int) $contact->crm_account_id !== (int) $this->input('crm_account_id')
                || (! $contact->is_active && (int) $contactId !== $deal?->crm_contact_id)) {
                $validator->errors()->add('crm_contact_id', 'Choose an active contact of this account.');
            }
        }

        if ($deal && ! $deal->canMoveTo($this->input('stage'))) {
            $validator->errors()->add('stage', 'A deal only moves forward through the pipeline.');
        }
    }

    public function recordData(): array
    {
        $data = parent::recordData();
        $data['chance'] = isset($data['chance']) ? (int) $data['chance'] : CrmDeal::STAGE_CHANCE[$data['stage']];
        if ($data['stage'] !== 'lost') {
            $data['lost_reason'] = null;
        }
        if (in_array($data['stage'], CrmDeal::CLOSED_STAGES, true)) {
            $data['chance'] = CrmDeal::STAGE_CHANCE[$data['stage']];   // won = 100 %, lost = 0 %
        }

        return $data;
    }
}
