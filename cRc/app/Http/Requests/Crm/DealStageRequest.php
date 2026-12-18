<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmDeal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Moving a deal to another stage (the board's buttons, POST /api/crm/deals/{deal}/stage). Forward only; lost needs a reason. */
class DealStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('deal'));
    }

    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::in(CrmDeal::STAGES)],
            'lost_reason' => ['nullable', 'string', 'max:255', 'required_if:stage,lost'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ! $this->route('deal')->canMoveTo($this->input('stage'))) {
                $validator->errors()->add('stage', 'A deal only moves forward through the pipeline.');
            }
        }];
    }
}
