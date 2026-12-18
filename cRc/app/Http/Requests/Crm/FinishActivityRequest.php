<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Marking open planned work done (with the call's outcome) or cancelled. Once finished it is final. */
class FinishActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('activity'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['done', 'cancelled'])],
            'outcome' => ['nullable', Rule::in(CrmActivity::OUTCOMES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
