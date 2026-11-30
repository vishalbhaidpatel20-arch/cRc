<?php

namespace App\Repositories;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EloquentCompanyRepository extends EloquentRepository implements CompanyRepository
{
    protected function model(): string
    {
        return Company::class;
    }

    public function listing(?string $search, string $status, int $perPage, array $filters = []): LengthAwarePaginator
    {
        return $this->query()
            ->withCount([
                'contacts' => fn ($q) => $q->active(),   // scopes from the HasActiveFlag trait
                'tickets',
                'tickets as open_tickets_count' => fn ($q) => $q->open(),
                'tickets as new_tickets_count' => fn ($q) => $q->where('status', 'open'),
                'tickets as working_tickets_count' => fn ($q) => $q->where('status', 'in_progress'),
                'tickets as waiting_tickets_count' => fn ($q) => $q->where('status', 'waiting'),
            ])
            ->search($search)
            ->when($status === 'active', fn ($q) => $q->active())
            ->when($status === 'inactive', fn ($q) => $q->inactive())
            ->when(! empty($filters['city']), fn ($q) => $q->where('city', $filters['city']))
            ->when(! empty($filters['industry']), fn ($q) => $q->where('industry', $filters['industry']))
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function filterValues(): array
    {
        // Through the model query, so an agent only gets values from the companies they can see.
        $values = fn (string $column) => $this->query()->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->pluck($column)->all();

        return ['city' => $values('city'), 'industry' => $values('industry')];
    }

    public function contactsOf(Company $company): Collection
    {
        return $company->contacts()->orderByDesc('is_primary')->orderBy('full_name')->get();
    }

    public function createWithCode(array $data): Company
    {
        return DB::transaction(function () use ($data) {
            // Insert with a temporary unique code, then set CMP### from the new id.
            $company = $this->query()->create($data + ['company_code' => 'TMP'.Str::random(12), 'is_active' => true]);
            $company->update(['company_code' => sprintf('CMP%03d', $company->company_id)]);

            return $company;
        });
    }

    public function pageOf(string $name, int $perPage): int
    {
        $before = $this->query()->active()->where('name', '<', $name)->count();

        return intdiv($before, $perPage) + 1;
    }
}
