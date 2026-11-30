<?php

namespace App\Repositories;

use App\Models\Interaction;
use App\Repositories\Contracts\InteractionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Not an EloquentRepository: the log is append-only, so it has no update and no generic find. */
class EloquentInteractionRepository implements InteractionRepository
{
    private function query()
    {
        return Interaction::query();   // the agent_visibility global scope applies
    }

    public function listing(array $filters, int $perPage): LengthAwarePaginator
    {
        $f = $filters + ['q' => null, 'channel' => null, 'topic' => null, 'contact_id' => null,
            'mine_user_id' => null, 'user_id' => null, 'from' => null, 'to' => null];

        return $this->query()
            ->with(['contact.company', 'user', 'ticket'])
            ->search($f['q'])
            ->when($f['channel'] !== null, fn ($q) => $q->where('interactions.channel', $f['channel']))
            ->when($f['topic'] !== null, fn ($q) => $q->where('interactions.topic', $f['topic']))
            ->when($f['contact_id'] !== null, fn ($q) => $q->where('interactions.contact_id', $f['contact_id']))
            ->when($f['mine_user_id'] !== null, fn ($q) => $q->where('interactions.user_id', $f['mine_user_id']))
            ->when($f['user_id'] !== null, fn ($q) => $q->where('interactions.user_id', $f['user_id']))
            ->when($f['from'], fn ($q) => $q->where('interactions.interaction_at', '>=', $f['from']->startOfDay()))
            ->when($f['to'], fn ($q) => $q->where('interactions.interaction_at', '<=', $f['to']->endOfDay()))
            ->orderByDesc('interactions.interaction_at')
            ->orderByDesc('interactions.interaction_id')
            ->paginate($perPage);
    }

    public function latestForContact(int $contactId, int $limit): Collection
    {
        return $this->query()->with(['user', 'ticket'])->where('contact_id', $contactId)
            ->orderByDesc('interaction_at')->orderByDesc('interaction_id')->limit($limit)->get();
    }

    public function countForContact(int $contactId): int
    {
        return $this->query()->where('contact_id', $contactId)->count();
    }

    public function forTicket(int $ticketId): Collection
    {
        return $this->query()->with(['contact', 'user'])->where('ticket_id', $ticketId)
            ->orderBy('interaction_at')->orderBy('interaction_id')->get();
    }

    public function latest(int $limit): Collection
    {
        return $this->query()->with(['contact', 'user', 'ticket'])
            ->latest('interaction_at')->latest('interaction_id')->limit($limit)->get();
    }

    public function latestByUser(int $userId, int $limit): Collection
    {
        return $this->query()->with(['contact', 'user', 'ticket'])->where('user_id', $userId)
            ->latest('interaction_at')->latest('interaction_id')->limit($limit)->get();
    }

    public function countSince(\DateTimeInterface $since): int
    {
        return $this->query()->where('interaction_at', '>=', $since)->count();
    }

    public function create(array $data): Interaction
    {
        return $this->query()->create($data);
    }
}
