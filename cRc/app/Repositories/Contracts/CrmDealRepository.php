<?php

namespace App\Repositories\Contracts;

use App\Models\CrmDeal;
use Illuminate\Support\Collection;

/** CRM deals. Extra listing filters: stage, account_id, contact_id, closing ("month" = expected to close this month). */
interface CrmDealRepository extends CrmListing
{
    /**
     * Open pipeline per stage: count, amount and weighted amount (amount x chance), in stage order, plus won/lost counts.
     *
     * @return array{stages: array<string, array{count: int, amount: float, weighted: float}>, won: int, lost: int, win_rate: ?int}
     */
    public function pipeline(): array;

    /** Open, active deals for the stage board, grouped by stage (every open stage present). */
    public function board(): Collection;

    /** Previous and next active deals in newest-first order. @return array{0: ?CrmDeal, 1: ?CrmDeal} */
    public function adjacentActive(int $dealId): array;
}
