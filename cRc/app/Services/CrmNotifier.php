<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\Crm\CrmDealClosed;
use App\Notifications\Crm\CrmRecordAssigned;
use App\Notifications\Crm\CrmTeamActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

/** Sends the CRM's own notifications (see App\Support\CrmNotifications). Nobody is notified about their own action. */
class CrmNotifier
{
    /** A record now belongs to someone other than the person who made the change. */
    public function assigned(string $record, Model $model, int $ownerId, User $by): void
    {
        if ($ownerId === $by->user_id) {
            return;
        }
        $owner = User::query()->active()->find($ownerId);
        $owner?->notify(new CrmRecordAssigned([
            'record' => $record,
            'id' => (int) $model->getKey(),
            'name' => (string) ($model->name ?? $model->title ?? ''),
            'by' => $by->full_name,
        ]));
    }

    /**
     * An agent added a lead, converted one, or completed a task, meeting or call: the admins hear about it.
     *
     * @param  'lead_added'|'lead_converted'|'work_done'  $event
     */
    public function teamActivity(string $event, string $record, Model $model, User $by): void
    {
        if ($by->isAdmin()) {
            return;
        }
        Notification::send(User::query()->active()->where('role', 'admin')->get(), new CrmTeamActivity([
            'event' => $event, 'record' => $record, 'id' => (int) $model->getKey(),
            'name' => (string) ($model->name ?? $model->title ?? ''), 'by' => $by->full_name,
        ]));
    }

    /** An agent won or lost a deal: the admins hear about it. */
    public function dealClosed(Model $deal, User $by): void
    {
        if ($by->isAdmin()) {
            return;
        }
        $admins = User::query()->active()->where('role', 'admin')->get();
        Notification::send($admins, new CrmDealClosed([
            'deal_id' => (int) $deal->crm_deal_id, 'name' => $deal->name, 'stage' => $deal->stage,
            'amount' => (float) $deal->amount, 'by' => $by->full_name,
        ]));
    }
}
