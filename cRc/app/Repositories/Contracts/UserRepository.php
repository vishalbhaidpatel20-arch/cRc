<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Users are soft-deleted (SoftDeletes): every method here leaves deleted agents out, except
 * deletedAgents(). Raw DB::table('users') and Rule::exists ignore that, so use these methods instead.
 */
interface UserRepository extends Repository
{
    /** The Users page list: admins first, then by name; the optional term searches name, email, phone and role. */
    public function listing(string $term, int $perPage): LengthAwarePaginator;

    /** Soft-deleted agents, newest deletion first, for the "Deleted agents" list. */
    public function deletedAgents(): Collection;

    /** The Users page (1-based) where this user sits. */
    public function pageOf(int $userId, int $perPage): int;

    /** Every agent that is not deleted (user_id, full_name), active or not, by name. */
    public function agents(): Collection;

    /** Agents that can be given tickets: active and not deleted (user_id, full_name), by name. */
    public function activeAgents(): Collection;

    /** Every active user, admins included (user_id, full_name), by name. */
    public function activeUsers(): Collection;

    /**
     * Creates an agent. The role is forced to "agent" and the account to active here, whatever $attributes say,
     * and the allowed companies are saved unless the agent has all of them.
     *
     * @param  int[]  $companyIds
     */
    public function createAgent(array $attributes, array $companyIds): User;

    /** Brings a deleted agent back, active again. */
    public function restore(User $user): User;
}
