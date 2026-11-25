<?php

namespace App\Repositories;

use App\Repositories\Contracts\Repository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent base class. Queries go through the model, so its global scopes (agent_visibility)
 * always apply. Do not call withoutGlobalScopes() here; a system job that needs that says so by name.
 */
abstract class EloquentRepository implements Repository
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    protected function query(): Builder
    {
        return ($this->model())::query();
    }

    public function find(int|string $id): ?Model
    {
        return $this->query()->find($id);
    }

    public function findOrFail(int|string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage);
    }

    public function create(array $data): Model
    {
        return $this->query()->create($data);
    }

    public function update(Model $model, array $data): Model
    {
        $model->update($data);

        return $model;
    }
}
