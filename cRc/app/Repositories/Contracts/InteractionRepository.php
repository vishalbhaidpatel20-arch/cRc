<?php

namespace App\Repositories\Contracts;

use App\Models\Interaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The conversation log. Every query goes through the Interaction model, so its agent_visibility scope
 * decides what an agent sees. The log is append-only: there is no update or delete here.
 */
interface InteractionRepository
{
    /**
     * The log page, newest first. $filters keys, all optional: q (search text), channel, topic, contact_id (int),
     * mine_user_id (int, "only mine"), user_id (int, one author), from, to (Carbon dates).
     * The caller validates the values and decides who may use user_id.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listing(array $filters, int $perPage): LengthAwarePaginator;

    /** A contact's latest conversations, newest first, with who logged them and their ticket. */
    public function latestForContact(int $contactId, int $limit): Collection;

    public function countForContact(int $contactId): int;

    /** A ticket's conversations, oldest first (the order they happened). */
    public function forTicket(int $ticketId): Collection;

    /** The latest conversations across the whole log, newest first (admin dashboard). */
    public function latest(int $limit): Collection;

    /** The latest conversations logged by one user, newest first (agent profile page). */
    public function latestByUser(int $userId, int $limit): Collection;

    /** How many conversations were logged on or after this moment. */
    public function countSince(\DateTimeInterface $since): int;

    /** Appends a conversation. */
    public function create(array $data): Interaction;
}
