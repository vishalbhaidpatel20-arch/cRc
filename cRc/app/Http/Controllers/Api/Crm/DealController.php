<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Requests\Crm\DealRequest;
use App\Http\Requests\Crm\DealStageRequest;
use App\Http\Resources\Crm\RecordResource;
use App\Models\CrmDeal;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmDealStages;
use App\Services\CrmNotifier;
use App\Services\CrmRecordSaver;
use Illuminate\Http\JsonResponse;

/** /api/crm/deals (see RecordController for the shared rules and list parameters). */
class DealController extends RecordController
{
    public function __construct(
        CrmRecordSaver $saver,
        private readonly CrmDealRepository $deals,
        private readonly CrmDealStages $stages,
        private readonly CrmNotifier $notifier,
    ) {
        parent::__construct($saver);
    }

    protected function repository(): CrmListing
    {
        return $this->deals;
    }

    protected function singular(): string
    {
        return 'deal';
    }

    protected function filterKeys(): array
    {
        return ['stage', 'account_id', 'contact_id', 'closing'];
    }

    protected function detailRelations(): array
    {
        return ['owner', 'account', 'contact', 'lead', 'stageHistory'];
    }

    public function store(DealRequest $request): JsonResponse
    {
        return $this->storeRecord($request);
    }

    public function show(CrmDeal $deal): JsonResponse
    {
        return $this->showRecord($deal);
    }

    public function update(DealRequest $request, CrmDeal $deal): JsonResponse
    {
        return $this->updateRecord($request, $deal);
    }

    public function toggleActive(CrmDeal $deal): JsonResponse
    {
        return $this->toggleRecord($deal);
    }

    /** POST /api/crm/deals/{deal}/stage {stage, lost_reason}: forward only; won/lost are final. */
    public function stage(DealStageRequest $request, CrmDeal $deal): JsonResponse
    {
        $this->stages->move($deal, $request->input('stage'), $request->user(), $request->input('lost_reason'));
        if ($deal->isClosed()) {
            $this->notifier->dealClosed($deal, $request->user());
        }

        return $this->success(new RecordResource($deal->refresh()->load($this->detailRelations())), 'Deal moved to '.CrmDeal::stageLabel($deal->stage).'.');
    }

    /** GET /api/crm/deals/pipeline: open deals per stage (count, amount, weighted), won/lost and the win rate. */
    public function pipeline(): JsonResponse
    {
        return $this->success($this->deals->pipeline(), 'Pipeline retrieved.');
    }
}
