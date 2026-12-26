<?php

namespace App\Http\Requests;

use App\Services\TenantImportCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantCsvImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return tenancy()->initialized && $this->user()?->isAdmin() === true;
    }

    public function rules(TenantImportCatalog $catalog): array
    {
        return [
            'entity' => ['required', 'string', Rule::in(array_keys($catalog->forPlan(tenant('plan') ?: 'complete')))],
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'entity.required' => 'Choose a data type.',
            'entity.in' => 'Choose an available data type.',
            'file.required' => 'Choose a CSV file to analyze.',
            'file.mimes' => 'Choose a CSV file saved as plain text.',
            'file.extensions' => 'Choose a file with the .csv extension.',
            'file.max' => 'Choose a CSV file no larger than 5 MB.',
        ];
    }
}
