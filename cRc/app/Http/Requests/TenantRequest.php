<?php

namespace App\Http\Requests;

use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;
use Stancl\Tenancy\Database\Models\Domain;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Tenant::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $subdomain = strtolower(trim((string) $this->input('subdomain')));
        $centralDomain = strtolower(trim((string) config('tenancy.central_domain', 'localhost')));
        $suffix = ".{$centralDomain}";

        if ($subdomain !== '' && str_ends_with($subdomain, $suffix)) {
            $subdomain = substr($subdomain, 0, -strlen($suffix));
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'subdomain' => $subdomain,
            'owner_name' => trim((string) $this->input('owner_name')),
            'owner_email' => strtolower(trim((string) $this->input('owner_email'))),
            'plan' => strtolower(trim((string) $this->input('plan'))),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'password_confirmation' => ['required', 'string'],
            'subdomain' => [
                'required',
                'string',
                'regex:/^[a-z0-9](?:[a-z0-9-]{0,48}[a-z0-9])?$/',
                'max:50',
            ],
            'plan' => ['required', 'string', 'in:support,crm,complete'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('subdomain')) {
                    return;
                }

                $centralDomain = (string) config('tenancy.central_domain', 'localhost');
                $domain = "{$this->input('subdomain')}.{$centralDomain}";

                if (Domain::query()->where('domain', $domain)->exists()) {
                    $validator->errors()->add('subdomain', 'This tenant domain is already in use.');
                }
            },
        ];
    }
}
