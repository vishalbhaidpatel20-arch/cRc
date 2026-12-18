<?php

namespace App\Http\Resources\Crm;

use App\Models\CrmActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CrmActivity */
class ActivityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->crm_activity_id,
            'lead_id' => $this->crm_lead_id,
            'account_id' => $this->crm_account_id,
            'contact_id' => $this->crm_contact_id,
            'deal_id' => $this->crm_deal_id,
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'status' => $this->status,
            'outcome' => $this->outcome,
            'due_at' => $this->due_at?->toIso8601String(),             // UTC
            'duration_minutes' => $this->duration_minutes,
            'remind_minutes' => $this->remind_minutes,
            'is_overdue' => $this->isOverdue(),
            'occurred_at' => $this->occurred_at?->toIso8601String(),   // UTC
            'by' => $this->whenLoaded('user', fn () => ['id' => $this->user->user_id, 'name' => $this->user->full_name]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
