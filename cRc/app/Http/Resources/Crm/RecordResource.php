<?php

namespace App\Http\Resources\Crm;

use App\Models\CrmCampaign;
use App\Models\CrmDeal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * One JSON shape for the CRM's owned records (accounts, contacts, deals, campaigns): "id", the record's columns (casts
 * applied: dates as ISO strings), "owner" as {id, name}, related records as {id, name} when loaded, plus a few derived
 * values (a deal's stage label, next stages and weighted amount; counts when the list added them).
 */
class RecordResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $model = $this->resource;
        $data = ['id' => $model->getKey()] + Arr::except($model->attributesToArray(), [$model->getKeyName(), 'owner_id']);

        $pair = fn ($related, string $key) => $related ? ['id' => $related->{$key}, 'name' => $related->name] : null;
        foreach (['account' => 'crm_account_id', 'contact' => 'crm_contact_id', 'lead' => 'crm_lead_id'] as $relation => $key) {
            if ($model->relationLoaded($relation)) {
                $data[$relation] = $pair($model->{$relation}, $key);
            }
        }
        if ($model->relationLoaded('owner')) {
            $data['owner'] = $model->owner ? ['id' => $model->owner->user_id, 'name' => $model->owner->full_name] : null;
        }

        if ($model instanceof CrmDeal) {
            $data += ['stage_label' => CrmDeal::stageLabel($model->stage), 'next_stages' => $model->nextStages(),
                'weighted_amount' => $model->weightedAmount(), 'is_closed' => $model->isClosed()];
            if ($model->relationLoaded('stageHistory')) {
                $data['stage_history'] = $model->stageHistory->map(fn ($h) => [
                    'from' => $h->from_stage, 'to' => $h->to_stage, 'by' => $h->user_id, 'changed_at' => $h->changed_at?->toIso8601String(),
                ])->all();
            }
        }
        if ($model instanceof CrmCampaign) {
            $data += ['channel_label' => CrmCampaign::label($model->channel), 'status_label' => CrmCampaign::label($model->status)];
        }

        return $data;
    }
}
