<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantCsvImportCancelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return tenancy()->initialized && $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{64}$/'],
        ];
    }
}
