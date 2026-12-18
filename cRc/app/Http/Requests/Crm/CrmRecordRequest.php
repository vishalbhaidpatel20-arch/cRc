<?php

namespace App\Http\Requests\Crm;

use App\Rules\ActiveUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared create/edit rules for CRM records with an owner. authorize() runs first: the policy (an agent reaching someone
 * else's record already got a 404 from the owner scope). Only admins pick the owner; agents always own what they create.
 * On API routes (api.*) an edit may send only the fields that change: the others keep the record's current values.
 */
abstract class CrmRecordRequest extends FormRequest
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** The route parameter that holds the record being edited. */
    abstract protected function routeKey(): string;

    /** The module's own field rules. @return array<string, mixed> */
    abstract protected function fieldRules(): array;

    /** Checks needing other records or the whole input (run once the rules passed). */
    protected function check(Validator $validator): void {}

    public function record(): ?Model
    {
        $record = $this->route($this->routeKey());

        return $record instanceof Model ? $record : null;
    }

    public function authorize(): bool
    {
        return $this->record()
            ? $this->user()->can('update', $this->record())
            : $this->user()->can('create', $this->modelClass());
    }

    protected function prepareForValidation(): void
    {
        if ($this->record() && $this->routeIs('api.*')) {
            $current = collect($this->record()->only(array_keys($this->fieldRules())))
                ->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();
            $this->merge(array_diff_key($current, $this->all()));
        }
    }

    public function rules(): array
    {
        $rules = $this->fieldRules();

        if ($this->user()->can('reassign', $this->record() ?? new ($this->modelClass()))) {
            $rules['owner_id'] = ['nullable', 'integer', ActiveUser::rule()];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                $this->check($validator);
            }
        }];
    }

    /** The columns to save, with the owner decided here (never taken from an agent's input). */
    public function recordData(): array
    {
        $data = $this->validated();

        if (! $this->record()) {
            $data['owner_id'] = $data['owner_id'] ?? $this->user()->user_id;
        } elseif (array_key_exists('owner_id', $data)) {
            $data['owner_id'] ??= $this->record()->owner_id;   // an empty owner box keeps the current owner
        }

        return $data;
    }

    /**
     * Is this id one the signed-in user may pick? Looked up through the model, so the owner scope applies (never
     * Rule::exists, which would bypass it). The record's current choice stays allowed even if it was deactivated since.
     *
     * @param  class-string<Model>  $model
     */
    protected function pickable(string $model, mixed $id, ?int $current = null): bool
    {
        if ($id === null || $id === '') {
            return true;
        }

        return (int) $id === $current || $model::query()->active()->whereKey((int) $id)->exists();
    }
}
