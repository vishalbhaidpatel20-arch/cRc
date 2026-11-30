<?php

namespace App\Repositories;

use App\Models\Company;
use App\Models\Contact;
use App\Models\ContactProfile;
use App\Models\ProductModule;
use App\Repositories\Contracts\ContactRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentContactRepository extends EloquentRepository implements ContactRepository
{
    protected function model(): string
    {
        return Contact::class;
    }

    public function listing(?string $search, ?int $companyId, string $status, int $perPage, array $filters = []): LengthAwarePaginator
    {
        $like = fn (string $part) => '%'.addcslashes($part, '%_\\').'%';

        return $this->query()
            ->with('company')
            ->when(! empty($filters['phone']), fn ($q) => $q->where(fn ($w) => $w
                ->where('phone', 'like', $like($filters['phone']))->orWhere('whatsapp_no', 'like', $like($filters['phone']))))
            ->when(! empty($filters['email']), fn ($q) => $q->where('contacts.email', 'like', $like($filters['email'])))
            ->when(! empty($filters['contacted_after']), fn ($q) => $q->where('last_contacted_at', '>=', $filters['contacted_after']))
            ->when(! empty($filters['contacted_before']), fn ($q) => $q->where('last_contacted_at', '<', $filters['contacted_before']))
            ->when(! empty($filters['never_contacted']), fn ($q) => $q->whereNull('last_contacted_at'))
            ->search($search)
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->when($status === 'active', fn ($q) => $q->active())       // HasActiveFlag writes "contacts.is_active"
            ->when($status === 'inactive', fn ($q) => $q->inactive())
            ->orderBy('full_name')
            ->paginate($perPage);
    }

    public function filterCompanies(): Collection
    {
        return Company::orderBy('name')->get(['company_id', 'name']);
    }

    public function formCompanies(Contact $contact): Collection
    {
        return Company::active()
            ->orWhere('company_id', $contact->company_id)
            ->orderBy('name')->get(['company_id', 'name']);
    }

    public function modules(): Collection
    {
        return ProductModule::orderBy('name')->get(['module_id', 'name']);
    }

    public function createWithExtras(array $data, array $moduleIds, ?string $preferredTime): Contact
    {
        return DB::transaction(function () use ($data, $moduleIds, $preferredTime) {
            $contact = $this->query()->create($data + ['is_active' => true]);
            $this->enforceSinglePrimary($contact);
            $this->saveExtras($contact, $moduleIds, $preferredTime);

            return $contact;
        });
    }

    public function updateWithExtras(Contact $contact, array $data, array $moduleIds, ?string $preferredTime): Contact
    {
        DB::transaction(function () use ($contact, $data, $moduleIds, $preferredTime) {
            $contact->update($data);
            $this->enforceSinglePrimary($contact);
            $this->saveExtras($contact, $moduleIds, $preferredTime);
        });

        return $contact;
    }

    public function pageOf(string $name, int $perPage): int
    {
        $before = $this->query()->active()->where('full_name', '<', $name)->count();

        return intdiv($before, $perPage) + 1;
    }

    /** @param  int[]  $moduleIds */
    private function saveExtras(Contact $contact, array $moduleIds, ?string $preferredTime): void
    {
        $contact->modules()->sync($moduleIds);

        if ($preferredTime !== null && $preferredTime !== '') {
            ContactProfile::updateOrCreate(['contact_id' => $contact->contact_id], ['preferred_time' => $preferredTime]);
        } else {
            ContactProfile::where('contact_id', $contact->contact_id)->update(['preferred_time' => null]);
        }
    }

    /** A company has at most one primary contact: marking one clears the others. */
    private function enforceSinglePrimary(Contact $contact): void
    {
        if ($contact->is_primary) {
            $this->query()->where('company_id', $contact->company_id)
                ->where('contact_id', '!=', $contact->contact_id)
                ->update(['is_primary' => 0]);
        }
    }
}
