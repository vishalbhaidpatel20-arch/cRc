<?php

namespace App\Repositories;

use App\Models\CrmContact;
use App\Repositories\Contracts\CrmContactRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCrmContactRepository extends EloquentCrmRepository implements CrmContactRepository
{
    protected array $with = ['owner', 'account'];

    protected array $sortable = ['name', 'last_contacted_at', 'created_at'];

    protected function model(): string
    {
        return CrmContact::class;
    }

    protected function filter(Builder $query, array $filters): void
    {
        $query->when(! empty($filters['account_id']), fn ($q) => $q->where('crm_contacts.crm_account_id', (int) $filters['account_id']));
    }

    public function forAccount(int $accountId, ?int $includeId = null): Collection
    {
        return $this->query()
            ->where('crm_account_id', $accountId)
            ->where(fn ($q) => $q->active()->when($includeId, fn ($o) => $o->orWhere('crm_contact_id', $includeId)))
            ->orderBy('name')
            ->get(['crm_contact_id', 'name', 'crm_account_id']);
    }

    public function adjacentActive(int $contactId): array
    {
        $contact = $this->query()->findOrFail($contactId);
        $previous = $this->query()->active()->where(function (Builder $query) use ($contact): void {
            $query->where('name', '<', $contact->name)
                ->orWhere(fn (Builder $query) => $query->where('name', $contact->name)
                    ->where('crm_contact_id', '<', $contact->crm_contact_id));
        })->orderByDesc('name')->orderByDesc('crm_contact_id')->first(['crm_contact_id']);
        $next = $this->query()->active()->where(function (Builder $query) use ($contact): void {
            $query->where('name', '>', $contact->name)
                ->orWhere(fn (Builder $query) => $query->where('name', $contact->name)
                    ->where('crm_contact_id', '>', $contact->crm_contact_id));
        })->orderBy('name')->orderBy('crm_contact_id')->first(['crm_contact_id']);

        return [$previous, $next];
    }

    /** Pickers show "Name (Account)" so two people with one name can be told apart. */
    public function pickList(?int $includeId = null): Collection
    {
        return $this->query()
            ->with('account:crm_account_id,name')
            ->where(fn ($q) => $q->active()->when($includeId, fn ($o) => $o->orWhere('crm_contacts.crm_contact_id', $includeId)))
            ->orderBy('name')
            ->limit(500)
            ->get(['crm_contact_id', 'name', 'crm_account_id'])
            ->each(fn ($c) => $c->name = $c->name.' ('.$c->account?->name.')');
    }
}
