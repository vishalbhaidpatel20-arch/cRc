<?php

namespace App\Repositories;

use App\Models\ProfileChangeRequest;
use App\Repositories\Contracts\ProfileChangeRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentProfileChangeRepository extends EloquentRepository implements ProfileChangeRepository
{
    protected function model(): string
    {
        return ProfileChangeRequest::class;
    }

    private function pending(): Builder
    {
        return $this->query()->where('status', 'pending');
    }

    public function pendingFor(int $userId): ?ProfileChangeRequest
    {
        return $this->pending()->where('user_id', $userId)->latest('request_id')->first();
    }

    public function allPending(): Collection
    {
        return $this->pending()->whereHas('user')->with('user')->orderBy('request_id')->get();
    }

    public function pendingCount(): int
    {
        return $this->pending()->whereHas('user')->count();
    }

    public function cancelPending(int $userId): int
    {
        return $this->pending()->where('user_id', $userId)->update(['status' => 'cancelled']);
    }

    public function claim(int $requestId, string $status, int $reviewerId): bool
    {
        return $this->pending()->whereKey($requestId)
            ->update(['status' => $status, 'reviewed_by' => $reviewerId, 'reviewed_at' => now()]) === 1;
    }
}
