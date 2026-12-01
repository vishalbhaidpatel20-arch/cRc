<?php

namespace App\Repositories\Contracts;

use App\Models\ProfileChangeRequest;
use Illuminate\Database\Eloquent\Collection;

interface ProfileChangeRepository extends Repository
{
    /** The user's request still waiting for an admin, or null. */
    public function pendingFor(int $userId): ?ProfileChangeRequest;

    /** Waiting requests of accounts that still exist, oldest first. */
    public function allPending(): Collection;

    public function pendingCount(): int;

    /** Marks the user's waiting request (if any) as cancelled. */
    public function cancelPending(int $userId): int;

    /** Takes a waiting request for this decision. False when it was already handled or replaced. */
    public function claim(int $requestId, string $status, int $reviewerId): bool;
}
