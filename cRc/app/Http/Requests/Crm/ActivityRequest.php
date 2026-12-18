<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmActivity;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Logging an activity (call, email, meeting, note) on a lead. authorize() runs first: CrmLeadPolicy::logActivity (the
 * owner or an admin, and the lead still open). The author is never taken from the input.
 */
class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('logActivity', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(CrmActivity::KINDS)],
            'body' => ['required', 'string', 'max:2000'],
            // Optional: when it happened (default now). Never in the future: this is a log, not a plan.
            'occurred_at' => ['nullable', 'date'],
        ];
    }

    /** Compared once it is on the UTC clock (a plain rule would compare the user's local time with UTC). */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->filled('occurred_at')
                && $this->occurredAt()->greaterThan(CarbonImmutable::now('UTC')->addMinute())) {
                $validator->errors()->add('occurred_at', 'An activity cannot be in the future.');
            }
        }];
    }

    private function occurredAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('occurred_at'), UserTime::zone($this))->utc();
    }

    /**
     * The activity columns. A time without a zone is read on the user's own clock (UserTime) and stored in UTC.
     *
     * @return array{kind: string, body: string, occurred_at: CarbonImmutable}
     */
    public function activityData(): array
    {
        $data = $this->validated();
        $data['occurred_at'] = empty($data['occurred_at']) ? CarbonImmutable::now('UTC') : $this->occurredAt();

        return $data;
    }
}
