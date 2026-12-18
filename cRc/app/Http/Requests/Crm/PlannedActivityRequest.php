<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Rules\ActiveUser;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Planning a task, meeting or call, or changing one that is still open. On the Tasks / Meetings / Calls pages the kind
 * comes from the route; only the calendar (one form for all three) sends it as input.
 * Linked records must be ones the user can see (through the scoped models). Only admins plan work for someone else.
 * The due time is typed on the user's own clock and stored in UTC.
 */
class PlannedActivityRequest extends FormRequest
{
    /** Linked record field => model. */
    public const LINKS = ['crm_lead_id' => CrmLead::class, 'crm_account_id' => CrmAccount::class,
        'crm_contact_id' => CrmContact::class, 'crm_deal_id' => CrmDeal::class];

    public function activity(): ?CrmActivity
    {
        $a = $this->route('activity');

        return $a instanceof CrmActivity ? $a : null;
    }

    public function authorize(): bool
    {
        return $this->activity()
            ? $this->user()->can('update', $this->activity())
            : $this->user()->can('create', CrmActivity::class);
    }

    protected function prepareForValidation(): void
    {
        $a = $this->activity();
        if ($a && $this->routeIs('api.*')) {
            $tz = UserTime::zone($this);
            $current = $a->only(['title', 'body', 'duration_minutes', 'remind_minutes', ...array_keys(self::LINKS)])
                + ['due_at' => $a->due_at ? UserTime::local($a->due_at, $tz)->format('Y-m-d H:i') : null];
            $this->merge(array_diff_key($current, $this->all()));
        }
    }

    /** The kind being planned: the page's (route default), else the input's (calendar). */
    public function kind(): string
    {
        return $this->activity()?->kind ?? $this->route('kind') ?? (string) $this->input('kind');
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'between:5,1440'],
            'remind_minutes' => ['nullable', 'integer', Rule::in(array_keys(CrmActivity::REMINDERS))],
        ];
        // The kind is only read from the input on the calendar (one form for all three); a page's own kind always wins.
        if (! $this->activity() && ! $this->route('kind')) {
            $rules['kind'] = ['required', Rule::in(CrmActivity::PLANNED_KINDS)];
        }
        foreach (array_keys(self::LINKS) as $field) {
            $rules[$field] = ['nullable', 'integer'];
        }
        if ($this->user()->can('reassign', CrmActivity::class)) {
            $rules['user_id'] = ['nullable', 'integer', ActiveUser::rule()];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach (self::LINKS as $field => $model) {
                $id = $this->input($field);
                if ($id && (int) $id !== $this->activity()?->{$field} && ! $model::query()->whereKey((int) $id)->exists()) {
                    $validator->errors()->add($field, 'Choose one of your own records.');
                }
            }
        }];
    }

    /** The columns to save. @return array<string, mixed> */
    public function activityData(): array
    {
        $data = $this->validated();
        $data['kind'] = $this->kind();
        $data['due_at'] = CarbonImmutable::parse($data['due_at'], UserTime::zone($this))->utc();
        $data['remind_minutes'] = isset($data['remind_minutes']) ? (int) $data['remind_minutes'] : null;

        if (! $this->activity()) {
            $data['user_id'] = $data['user_id'] ?? $this->user()->user_id;
        } elseif (array_key_exists('user_id', $data)) {
            $data['user_id'] ??= $this->activity()->user_id;
        }

        return $data;
    }
}
