<?php

namespace App\Repositories\Contracts;

use App\Models\Contact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ContactRepository extends Repository
{
    /**
     * Contacts for the list page: search, one company, "active" / "inactive" / any other value = all, by name.
     * $filters (optional): phone (part of the phone or WhatsApp number), email (part of it), contacted_after /
     * contacted_before (moments, compared with last_contacted_at), never_contacted (bool).
     *
     * @param  array<string, mixed>  $filters
     */
    public function listing(?string $search, ?int $companyId, string $status, int $perPage, array $filters = []): LengthAwarePaginator;

    /** Every company (id, name), for the list's company filter. */
    public function filterCompanies(): Collection;

    /** Active companies plus the contact's current one (id, name), for the contact form. */
    public function formCompanies(Contact $contact): Collection;

    /** Every product module (id, name), for the contact form's tick boxes. */
    public function modules(): Collection;

    /**
     * Creates the contact, makes it the only primary one of its company when asked, and saves its
     * modules and preferred time, all in one transaction.
     *
     * @param  int[]  $moduleIds
     */
    public function createWithExtras(array $data, array $moduleIds, ?string $preferredTime): Contact;

    /** @param  int[]  $moduleIds */
    public function updateWithExtras(Contact $contact, array $data, array $moduleIds, ?string $preferredTime): Contact;

    /** The list page (1-based) where an active contact named $name sits, the list being ordered by name. */
    public function pageOf(string $name, int $perPage): int;
}
