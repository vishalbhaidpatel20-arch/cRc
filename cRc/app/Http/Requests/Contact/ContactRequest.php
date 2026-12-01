<?php

namespace App\Http\Requests\Contact;

use App\Models\Contact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creating and editing a contact (admin only: see the routes). */
class ContactRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'company_id')],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190',
                Rule::unique('contacts', 'email')->ignore($this->route('contact')?->contact_id, 'contact_id')],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'product_role' => ['required', Rule::in(Contact::PRODUCT_ROLES)],
            'preferred_channel' => ['required', Rule::in(Contact::CHANNELS)],
            'preferred_time' => ['nullable', 'string', 'max:40'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['integer', Rule::exists('product_modules', 'module_id')],
        ];
    }

    /** The validated fields plus the "main contact" box (unticked boxes are not sent at all). */
    public function contactData(): array
    {
        return ['is_primary' => $this->boolean('is_primary')] + $this->validated();
    }
}
