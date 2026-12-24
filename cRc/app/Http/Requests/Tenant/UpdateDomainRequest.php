<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Stancl\Tenancy\Database\Models\Domain;

class UpdateDomainRequest extends FormRequest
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

        $this->merge(['subdomain' => $subdomain]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subdomain' => [
                'required',
                'string',
                'regex:/^[a-z0-9](?:[a-z0-9-]{0,48}[a-z0-9])?$/',
                'max:50',
            ],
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
                $tenant = $this->route('tenant');
                $query = Domain::query()->where('domain', $domain);

                if ($tenant instanceof Tenant) {
                    $query->where('tenant_id', '!=', $tenant->getTenantKey());
                }

                if ($query->exists()) {
                    $validator->errors()->add('subdomain', 'This tenant domain is already in use.');
                }
            },
        ];
    }
}
