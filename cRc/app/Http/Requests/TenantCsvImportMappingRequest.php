<?php

namespace App\Http\Requests;

use App\Services\TenantImportCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantCsvImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return tenancy()->initialized && $this->user()?->isAdmin() === true;
    }

    public function rules(TenantImportCatalog $catalog): array
    {
        return [
            'entity' => ['required', 'string', Rule::in(array_keys($catalog->forPlan(tenant('plan') ?: 'complete')))],
            'token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{64}$/'],
            'mapping' => ['required', 'array'],
            'mapping.*' => ['required', 'string', 'max:64'],
        ];
    }
}
