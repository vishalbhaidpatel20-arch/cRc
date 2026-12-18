<?php

namespace App\Http\Requests\Crm;

use App\Rules\ActiveUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Handing a lead to another owner (admins only, by CrmLeadPolicy::reassign). */
class AssignLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reassign', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            // Only active people; Rule::exists ignores SoftDeletes, so deleted agents are excluded by hand.
            'owner_id' => ['required', 'integer', ActiveUser::rule()],
        ];
    }
}
