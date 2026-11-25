<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentUserRepository extends EloquentRepository implements UserRepository
{
    protected function model(): string
    {
        return User::class;
    }

    /** The list order, with the id as a tie-break so pages never overlap. Soft-deleted users are left out. */
    private function ordered()
    {
        return $this->query()->orderBy('role')->orderBy('full_name')->orderBy('user_id');
    }

    public function listing(string $term, int $perPage): LengthAwarePaginator
    {
        return $this->ordered()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('role', 'like', $like));
            })
            ->paginate($perPage);
    }

    public function deletedAgents(): Collection
    {
        return $this->query()->onlyTrashed()->where('role', User::ROLE_AGENT)->orderByDesc('deleted_at')->orderBy('user_id')->get();
    }

    public function pageOf(int $userId, int $perPage): int
    {
        $position = $this->ordered()->pluck('user_id')->search($userId);

        return intdiv((int) $position, $perPage) + 1;
    }

    public function agents(): Collection
    {
        return $this->query()->where('role', User::ROLE_AGENT)->orderBy('full_name')->get(['user_id', 'full_name']);
    }

    public function activeAgents(): Collection
    {
        return $this->query()->where('role', User::ROLE_AGENT)->active()->orderBy('full_name')->get(['user_id', 'full_name']);
    }

    public function activeUsers(): Collection
    {
        return $this->query()->active()->orderBy('full_name')->get(['user_id', 'full_name']);
    }

    public function createAgent(array $attributes, array $companyIds): User
    {
        return DB::transaction(function () use ($attributes, $companyIds) {
            // role is forced to "agent" here: it is never read from the caller.
            $agent = $this->query()->create(['role' => User::ROLE_AGENT, 'is_active' => true] + $attributes);

            if (! $agent->all_companies) {
                $agent->companies()->sync($companyIds);
            }

            return $agent;
        });
    }

    public function restore(User $user): User
    {
        DB::transaction(function () use ($user) {
            $user->restore();
            $user->forceFill(['is_active' => true])->save();
        });

        return $user;
    }
}
