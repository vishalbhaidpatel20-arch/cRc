<?php

namespace App\Http\Resources\Crm;

use App\Models\CrmLead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CrmLead */
class LeadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->crm_lead_id,
            'name' => $this->name,
            'company_name' => $this->company_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'status_label' => CrmLead::statusLabel($this->status),
            'next_statuses' => $this->nextStatuses(),
            'score' => $this->score,
            'is_active' => $this->is_active,
            'campaign_id' => $this->crm_campaign_id,
            'converted_at' => $this->converted_at?->toIso8601String(),
            'converted' => $this->converted_at ? [
                'account_id' => $this->converted_account_id, 'contact_id' => $this->converted_contact_id, 'deal_id' => $this->converted_deal_id,
            ] : null,
            'can_convert' => $this->canBeConverted(),
            'source' => $this->whenLoaded('source', fn () => $this->source ? ['id' => $this->source->crm_source_id, 'name' => $this->source->name] : null),
            'owner' => $this->whenLoaded('owner', fn () => ['id' => $this->owner->user_id, 'name' => $this->owner->full_name]),
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
