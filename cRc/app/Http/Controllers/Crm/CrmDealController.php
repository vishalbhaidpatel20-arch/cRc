<?php

namespace App\Http\Controllers\Crm;

use App\Http\Requests\Crm\DealRequest;
use App\Http\Requests\Crm\DealStageRequest;
use App\Models\CrmDeal;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmDealStages;
use App\Services\CrmNotifier;
use App\Services\CrmRecordSaver;
use App\Support\DeskPage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * CRM deals: the sales pipeline. Stages only move forward (qualified, proposal, negotiation, then won or lost, which are
 * final). Every create and stage change writes the stage history (App\Services\CrmDealStages).
 */
class CrmDealController extends CrmRecordController
{
    public function __construct(
        CrmLeadRepository $leads,
        CrmRecordSaver $saver,
        private readonly CrmDealRepository $deals,
        private readonly CrmAccountRepository $accounts,
        private readonly CrmContactRepository $contacts,
        private readonly CrmActivityRepository $activities,
        private readonly CrmDealStages $stages,
        private readonly CrmNotifier $notifier,
    ) {
        parent::__construct($leads, $saver);
    }

    protected function repository(): CrmListing
    {
        return $this->deals;
    }

    protected function modelClass(): string
    {
        return CrmDeal::class;
    }

    protected function slug(): string
    {
        return 'deals';
    }

    protected function singular(): string
    {
        return 'deal';
    }

    protected function blank(Request $request): array
    {
        return parent::blank($request) + ['stage' => 'qualified', 'chance' => CrmDeal::STAGE_CHANCE['qualified'], 'amount' => 0,
            'crm_account_id' => $request->integer('account_id') ?: null];
    }

    protected function filterKeys(): array
    {
        return ['stage', 'account_id', 'closing'];
    }

    protected function listData(Request $request): array
    {
        return ['pipeline' => $this->deals->pipeline(), 'filterAccounts' => $this->accounts->pickList()];
    }

    /** @param  CrmDeal  $record */
    protected function formData(Model $record): array
    {
        return [
            'accounts' => $this->accounts->pickList($record->crm_account_id),
            // Every visible contact, labelled with its account; DealRequest checks it belongs to the chosen account.
            'contacts' => $this->contacts->pickList($record->crm_contact_id),
        ];
    }

    /** @param  CrmDeal  $record */
    protected function showData(Model $record): array
    {
        $record->loadMissing(['account', 'contact', 'lead']);

        return [
            'adjacentDeals' => $this->deals->adjacentActive($record->getKey()),
            'history' => $record->stageHistory()->with('user:user_id,full_name,deleted_at')->get(),
            'activities' => $this->activities->forRecord('crm_deal_id', $record->crm_deal_id),
        ];
    }

    /** The pipeline board: open deals in a column per stage, with buttons to move each one forward. */
    public function board(): Response
    {
        return DeskPage::render('crm.deals.board', ['columns' => $this->deals->board(), 'pipeline' => $this->deals->pipeline()]);
    }

    public function moveStage(DealStageRequest $request, CrmDeal $deal): RedirectResponse
    {
        $this->stages->move($deal, $request->input('stage'), $request->user(), $request->input('lost_reason'));
        if ($deal->isClosed()) {
            $this->notifier->dealClosed($deal, $request->user());
        }

        return back()->with('status', "{$deal->name} moved to ".CrmDeal::stageLabel($deal->stage).'.');
    }

    public function show(CrmDeal $deal): Response
    {
        return $this->showRecord($deal);
    }

    public function store(DealRequest $request): RedirectResponse
    {
        return $this->storeRecord($request);
    }

    public function edit(CrmDeal $deal): Response
    {
        return $this->editRecord($deal);
    }

    public function update(DealRequest $request, CrmDeal $deal): RedirectResponse
    {
        return $this->updateRecord($request, $deal);
    }

    public function toggleActive(CrmDeal $deal): RedirectResponse
    {
        return $this->toggleRecord($deal);
    }
}
