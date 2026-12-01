<?php

namespace App\Http\Requests\Module;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Adding or renaming a product module (admin only: see the routes). */
class ModuleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100',
                Rule::unique('product_modules', 'name')->ignore($this->route('module')?->module_id, 'module_id')],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
