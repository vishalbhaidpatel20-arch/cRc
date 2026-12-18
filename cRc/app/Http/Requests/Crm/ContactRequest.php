<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmAccount;
use App\Models\CrmContact;
use Illuminate\Validation\Validator;

/** Creating and editing a CRM contact. The account must be one the user can see (through the scoped model). */
class ContactRequest extends CrmRecordRequest
{
    protected function modelClass(): string
    {
        return CrmContact::class;
    }

    protected function routeKey(): string
    {
        return 'contact';
    }

    protected function fieldRules(): array
    {
        return [
            'crm_account_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function check(Validator $validator): void
    {
        if (! $this->pickable(CrmAccount::class, $this->input('crm_account_id'), $this->record()?->crm_account_id)) {
            $validator->errors()->add('crm_account_id', 'Choose one of your active accounts.');
        }
    }
}
