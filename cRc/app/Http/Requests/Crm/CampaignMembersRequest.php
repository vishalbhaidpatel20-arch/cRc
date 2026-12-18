<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmContact;
use App\Models\CrmLead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Adding leads and contacts to a campaign. Only ones the user can see (through the scoped models). */
class CampaignMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('campaign'));
    }

    public function rules(): array
    {
        return [
            'lead_ids' => ['nullable', 'array', 'max:200'],
            'lead_ids.*' => ['integer'],
            'contact_ids' => ['nullable', 'array', 'max:200'],
            'contact_ids.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->leadIds() === [] && $this->contactIds() === []) {
                $validator->errors()->add('lead_ids', 'Pick at least one lead or contact.');

                return;
            }
            // One query per kind for the whole list.
            if (CrmLead::query()->whereKey($this->leadIds())->count() !== count($this->leadIds())) {
                $validator->errors()->add('lead_ids', 'Choose only your own leads.');
            }
            if (CrmContact::query()->whereKey($this->contactIds())->count() !== count($this->contactIds())) {
                $validator->errors()->add('contact_ids', 'Choose only your own contacts.');
            }
        }];
    }

    /** @return list<int> */
    public function leadIds(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->input('lead_ids', []))));
    }

    /** @return list<int> */
    public function contactIds(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->input('contact_ids', []))));
    }
}
