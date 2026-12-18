<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmCampaignMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Changing one member's status (added, contacted, responded). */
class CampaignMemberStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('campaign'));
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in(CrmCampaignMember::STATUSES)]];
    }
}
