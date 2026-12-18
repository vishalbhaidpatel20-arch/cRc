<?php

namespace App\Services;

use App\Http\Requests\Crm\CrmRecordRequest;
use App\Models\CrmDeal;
use App\Repositories\Contracts\CrmListing;
use Illuminate\Database\Eloquent\Model;

/**
 * Saves a CRM record from its Form Request, for the web pages and the API alike: deals go through CrmDealStages (stage
 * history), everything else through its repository. Then the notifications: the new owner when someone else gave them
 * the record, and the admins when an agent closes a deal.
 */
class CrmRecordSaver
{
    public function __construct(
        private readonly CrmDealStages $stages,
        private readonly CrmNotifier $notifier,
    ) {}

    public function save(string $record, CrmListing $repository, CrmRecordRequest $request, ?Model $model): Model
    {
        $data = $request->recordData();
        $by = $request->user();
        $previousOwner = $model?->owner_id;
        $wasClosed = $model instanceof CrmDeal && $model->isClosed();

        if ($record === 'deal') {
            $model = $model ? $this->stages->update($model, $data, $by) : $this->stages->create($data + ['is_active' => true], $by);
        } else {
            $model = $model ? $repository->update($model, $data) : $repository->create($data + ['is_active' => true]);
        }

        if ($model->owner_id !== $previousOwner) {
            $this->notifier->assigned($record, $model, $model->owner_id, $by);
        }
        if ($model instanceof CrmDeal && ! $wasClosed && $model->isClosed()) {
            $this->notifier->dealClosed($model, $by);
        }

        return $model;
    }
}
