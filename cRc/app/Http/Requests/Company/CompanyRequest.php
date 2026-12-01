<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** Creating and editing a company (admin only: see the routes). */
class CompanyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],   // no SVG: it can carry scripts
            'name' => ['required', 'string', 'max:150',
                Rule::unique('companies', 'name')->ignore($this->route('company')?->company_id, 'company_id')],
            'industry' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    /** The company columns. The logo file and the "remove" box are handled by the controller. */
    public function companyData(): array
    {
        return Arr::except($this->validated(), ['logo', 'remove_logo']);
    }
}
