<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The signed-in user editing their own profile. Only the fields listed here can change: role, active flag and company
 * access are never read from the request. A new email (the sign-in name) or password needs the current password.
 */
class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        $needsPassword = $this->filled('password')
            || strcasecmp((string) $this->input('email'), $this->user()->email) !== 0;

        return [
            'full_name' => ['required', 'string', 'max:120'],
            // Also counts soft-deleted agents: their row keeps the address.
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->user()->user_id, 'user_id')],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            // No SVG: it could carry script.
            'photo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'current_password' => $needsPassword ? ['required', 'string', 'current_password'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Type your current password to change your email or password.',
            'current_password.current_password' => 'That password is not correct.',
            'email.unique' => 'This email is already used.',
            'photo.mimes' => 'The photo must be a PNG, JPG or WebP picture.',
            'photo.max' => 'The photo may be at most 2 MB.',
            'photo.uploaded' => 'The photo could not be uploaded. It may be too large.',
        ];
    }

    /** What to save on the user. */
    public function profileData(): array
    {
        $data = collect($this->validated())->except(['password', 'current_password', 'photo', 'remove_photo'])->all();

        if ($this->filled('password')) {
            $data['password_hash'] = $this->validated('password');   // hashed by the model cast
        }

        return $data;
    }
}
