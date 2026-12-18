<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmAccount;

/** Creating and editing a CRM account. */
class AccountRequest extends CrmRecordRequest
{
    protected function modelClass(): string
    {
        return CrmAccount::class;
    }

    protected function routeKey(): string
    {
        return 'account';
    }

    protected function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url:http,https', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
        ];
    }
}
