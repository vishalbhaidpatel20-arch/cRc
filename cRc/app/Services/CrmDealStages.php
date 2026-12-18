<?php

namespace App\Services;

use App\Models\CrmDeal;
use App\Models\CrmDealStageChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The one place a deal is created or changes stage, so the stage history (`crm_deal_stage_history`) is always written:
 * a row when the deal is created and one for every stage change. Won/lost set closed_at; the chance follows the stage
 * unless one was given.
 */
class CrmDealStages
{
    /** @param  array<string, mixed>  $data */
    public function create(array $data, User $by): CrmDeal
    {
        return DB::transaction(function () use ($data, $by) {
            $deal = CrmDeal::create($data);
            if ($deal->isClosed()) {
                $deal->forceFill(['closed_at' => now()->utc()])->save();   // closed_at is system-set, never mass-assigned
            }
            $this->record($deal, null, $deal->stage, $by);

            return $deal;
        });
    }

    /** Saves the deal's fields; a stage change also records history. @param  array<string, mixed>  $data */
    public function update(CrmDeal $deal, array $data, User $by): CrmDeal
    {
        return DB::transaction(function () use ($deal, $data, $by) {
            $from = $deal->stage;
            $to = $data['stage'] ?? $from;

            if ($to !== $from) {
                abort_unless($deal->canMoveTo($to), 422, 'A deal only moves forward through the pipeline.');
                $data['chance'] = in_array($to, CrmDeal::CLOSED_STAGES, true) || ! isset($data['chance']) ? CrmDeal::STAGE_CHANCE[$to] : $data['chance'];
            }

            $deal->fill($data);
            if ($to !== $from) {
                $deal->forceFill(['closed_at' => in_array($to, CrmDeal::CLOSED_STAGES, true) ? now()->utc() : null]);
            }
            $deal->save();
            if ($to !== $from) {
                $this->record($deal, $from, $to, $by);
            }

            return $deal;
        });
    }

    /** Moves a deal to a stage from the board or the API. */
    public function move(CrmDeal $deal, string $stage, User $by, ?string $lostReason = null): CrmDeal
    {
        return $this->update($deal, ['stage' => $stage, 'lost_reason' => $stage === 'lost' ? $lostReason : null], $by);
    }

    private function record(CrmDeal $deal, ?string $from, string $to, User $by): void
    {
        CrmDealStageChange::create([
            'crm_deal_id' => $deal->crm_deal_id, 'from_stage' => $from, 'to_stage' => $to,
            'user_id' => $by->user_id, 'changed_at' => now()->utc(),
        ]);
    }
}
