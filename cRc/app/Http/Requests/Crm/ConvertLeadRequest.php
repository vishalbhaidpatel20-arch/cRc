<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Converting a qualified lead (CrmLeadPolicy::convert: the owner or an admin, the lead not yet converted). It becomes a
 * contact at a new or an existing account, and optionally a deal. The existing account must be one the user can see.
 */
class ConvertLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('convert', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'account_mode' => ['required', 'in:new,existing'],
            'crm_account_id' => ['nullable', 'required_if:account_mode,existing', 'integer'],
            'account_name' => ['nullable', 'required_if:account_mode,new', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'create_deal' => ['nullable', 'boolean'],
            'deal_name' => ['nullable', 'required_if_accepted:create_deal', 'string', 'max:150'],
            'deal_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'deal_expected_close' => ['nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->input('account_mode') === 'existing'
                && ! CrmAccount::query()->active()->whereKey((int) $this->input('crm_account_id'))->exists()) {
                $validator->errors()->add('crm_account_id', 'Choose one of your active accounts.');
            }
        }];
    }
}
