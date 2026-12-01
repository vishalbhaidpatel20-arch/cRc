<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** An admin creating an agent (admin only: see the routes). The role is never read from the request. */
class StoreAgentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            // unique:users also counts soft-deleted agents (their row keeps the address), so the message says so.
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'all_companies' => ['required', 'boolean'],
            'companies' => ['exclude_if:all_companies,1', 'required', 'array', 'min:1'],
            'companies.*' => ['integer', 'exists:companies,company_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already used, possibly by a deleted agent (deleted accounts keep their address).',
        ];
    }
}
