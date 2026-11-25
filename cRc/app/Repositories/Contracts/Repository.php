<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/**
 * Basic data access shared by every repository.
 *
 * A repository only reads and writes. Who may see or change a row stays in the model's global
 * scopes and policies (never decided here), so an agent still gets a 404 for rows that are not theirs.
 */
interface Repository
{
    public function find(int|string $id): ?Model;

    public function findOrFail(int|string $id): Model;

    public function paginate(int $perPage): LengthAwarePaginator;

    public function create(array $data): Model;

    public function update(Model $model, array $data): Model;
}
