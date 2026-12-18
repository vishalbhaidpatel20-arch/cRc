<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmCampaign;
use Illuminate\Validation\Rule;

/** Creating and editing a CRM campaign (tracking only). */
class CampaignRequest extends CrmRecordRequest
{
    protected function modelClass(): string
    {
        return CrmCampaign::class;
    }

    protected function routeKey(): string
    {
        return 'campaign';
    }

    protected function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', Rule::in(CrmCampaign::CHANNELS)],
            'status' => ['required', Rule::in(CrmCampaign::STATUSES)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    public function recordData(): array
    {
        $data = parent::recordData();
        $data['budget'] = (float) ($data['budget'] ?? 0);

        return $data;
    }
}
