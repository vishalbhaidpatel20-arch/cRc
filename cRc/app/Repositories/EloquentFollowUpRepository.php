<?php

namespace App\Repositories;

use App\Models\FollowUp;
use App\Repositories\Contracts\FollowUpRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentFollowUpRepository extends EloquentRepository implements FollowUpRepository
{
    protected function model(): string
    {
        return FollowUp::class;
    }

    public function listing(string $filter, string $term, ?int $assignedTo, int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->with(['contact.company', 'assignee'])
            ->when($assignedTo !== null, fn ($q) => $q->where('assigned_to', $assignedTo))
            ->when($filter === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->when($filter === 'overdue', fn ($q) => $q->where('status', 'pending')->whereDate('due_date', '<', today()))
            ->when($filter === 'due', fn ($q) => $q->where('status', 'pending')->whereDate('due_date', '<=', today()))
            ->when($filter === 'today', fn ($q) => $q->where('status', 'pending')->whereDate('due_date', today()))
            ->when($filter === 'upcoming', fn ($q) => $q->where('status', 'pending')->whereDate('due_date', '>', today()))
            ->when($filter === 'done', fn ($q) => $q->where('status', 'done'))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('description', 'like', $like)
                    ->orWhereHas('contact', fn ($c) => $c->where('full_name', 'like', $like)
                        ->orWhereHas('company', fn ($co) => $co->where('name', 'like', $like))));
            })
            ->when($filter === 'done', fn ($q) => $q->orderByDesc('completed_at'), fn ($q) => $q->orderBy('due_date'))
            ->orderBy('follow_up_id')
            ->paginate($perPage);
    }

    public function pendingBetween(int $userId, string $from, string $to): Collection
    {
        return $this->query()->with('contact.company')
            ->where('assigned_to', $userId)->where('status', 'pending')
            ->whereBetween('due_date', [$from, $to])
            ->orderBy('due_date')->get();
    }

    public function dueCount(int $userId, string $date): int
    {
        return $this->query()->where('assigned_to', $userId)->where('status', 'pending')->whereDate('due_date', '<=', $date)->count();
    }

    public function overdueCount(): int
    {
        return $this->query()->where('status', 'pending')->where('due_date', '<', today())->count();
    }

    public function dueForAgent(int $userId): Collection
    {
        return $this->query()->with('contact.company')
            ->where('assigned_to', $userId)
            ->where('status', 'pending')
            ->whereDate('due_date', '<=', today())
            ->orderBy('due_date')->get();
    }

    public function markDone(FollowUp $followUp): FollowUp
    {
        if ($followUp->status === 'pending') {
            $followUp->update(['status' => 'done', 'completed_at' => now()]);
        }

        return $followUp;
    }
}
