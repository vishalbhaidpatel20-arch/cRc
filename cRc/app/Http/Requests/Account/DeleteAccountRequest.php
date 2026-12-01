<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

/** An agent deleting their own account must type their current password. */
class DeleteAccountRequest extends FormRequest
{
    public function rules(): array
    {
        return ['password' => ['required', 'string']];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $hash = $this->user()->password_hash;

            if ($validator->errors()->isEmpty() && (! $hash || ! Hash::check($this->input('password'), $hash))) {
                $validator->errors()->add('password', 'That password is not correct.');
            }
        }];
    }
}
