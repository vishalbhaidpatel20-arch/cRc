<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Contact;
use App\Models\CrmAccount;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmSource;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\TicketRepository;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class TenantCsvImporter
{
    private const MAX_ROWS = 500;

    public function __construct(
        private readonly TenantImportCatalog $catalog,
        private readonly CompanyRepository $companies,
        private readonly ContactRepository $contacts,
        private readonly TicketRepository $tickets,
        private readonly CrmLeadRepository $crmLeads,
        private readonly CrmAccountRepository $crmAccounts,
        private readonly CrmContactRepository $crmContacts,
        private readonly CrmCampaignRepository $crmCampaigns,
        private readonly CrmDealStages $dealStages,
        private readonly TenantCsvColumnMapper $columnMapper,
    ) {}

    /**
     * @return array{entity: string, entity_key: string, expected_headers: list<string>, header_hint: ?string, imported: int, skipped: int, errors: int, total: int, row_errors: list<string>, skipped_rows: list<string>}
     */
    public function import(UploadedFile $file, string $entity, User $admin, ?array $mapping = null): array
    {
        abort_unless(tenancy()->initialized && tenant() !== null && $admin->isAdmin(), 404);
        abort_unless(array_key_exists($entity, $this->catalog->forPlan(tenant('plan') ?: 'complete')), 404);

        $result = [
            'entity' => $this->catalog->get($entity)['label'],
            'entity_key' => $entity,
            'expected_headers' => $this->catalog->get($entity)['headers'],
            'header_hint' => null,
            'imported' => 0,
            'skipped' => 0,
            'errors' => 0,
            'total' => 0,
            'row_errors' => [],
            'skipped_rows' => [],
        ];
        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            $result['errors'] = 1;
            $result['row_errors'][] = 'CSV file could not be opened.';

            return $result;
        }

        try {
            $headerRow = 0;
            do {
                $headers = fgetcsv($stream, null, ',', '"', '');
                $headerRow++;
            } while ($headers !== false && $this->isBlankRow($headers));

            if ($headers === false || $this->isBlankRow($headers)) {
                $result['errors'] = 1;
                $result['row_errors'][] = 'Header row: CSV is empty.';

                return $result;
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $sourceHeaders = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
            $entityDefinition = $this->catalog->get($entity);
            if ($mapping === null) {
                $headerErrors = $this->headerErrors($sourceHeaders, $entityDefinition);

                if ($headerErrors !== []) {
                    $result['errors'] = count($headerErrors);
                    $result['row_errors'] = array_map(fn ($error) => "Header row: {$error}", $headerErrors);
                    $result['header_hint'] = $this->headerMismatchHint($sourceHeaders, $entity);

                    return $result;
                }

                $headers = $sourceHeaders;
            } else {
                try {
                    $mapping = $this->columnMapper->validateMapping($mapping, count($sourceHeaders), $entityDefinition);
                } catch (TenantImportReviewException $exception) {
                    $result['errors'] = 1;
                    $result['row_errors'][] = 'Header row: '.$exception->getMessage();

                    return $result;
                }
                $headers = $entityDefinition['headers'];
            }

            $rowNumber = $headerRow;

            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $rowNumber++;

                if ($this->isBlankRow($values)) {
                    continue;
                }

                $result['total']++;

                if ($result['total'] > self::MAX_ROWS) {
                    $result['errors']++;
                    $result['row_errors'][] = 'Row '.$rowNumber.': maximum of '.self::MAX_ROWS.' data rows per import; remaining rows were not processed.';
                    break;
                }

                if (count($values) !== count($sourceHeaders)) {
                    $result['errors']++;
                    $result['row_errors'][] = "Row {$rowNumber}: expected ".count($sourceHeaders).' columns but found '.count($values).'.';

                    continue;
                }

                if (! mb_check_encoding(implode('', array_map('strval', $values)), 'UTF-8')) {
                    $result['errors']++;
                    $result['row_errors'][] = "Row {$rowNumber}: row is not valid UTF-8.";

                    continue;
                }

                if ($mapping !== null) {
                    $row = $this->columnMapper->mapValues($values, $mapping, $entityDefinition['headers']);
                } else {
                    $row = array_combine($sourceHeaders, array_map(fn ($value) => trim((string) $value), $values));
                    $row = array_map(fn ($value) => $value === '' ? null : $value, $row);
                }

                try {
                    $outcome = DB::transaction(fn () => $this->importRow($entity, $row, $admin));

                    if ($outcome === null) {
                        $result['imported']++;
                    } else {
                        $result['skipped']++;
                        $result['skipped_rows'][] = "Row {$rowNumber}: duplicate — {$outcome}.";
                    }
                } catch (DomainException $exception) {
                    $result['errors']++;
                    $result['row_errors'][] = "Row {$rowNumber}: {$exception->getMessage()}";
                } catch (QueryException $exception) {
                    if ($this->isUniqueConstraintViolation($exception)) {
                        $result['skipped']++;
                        $result['skipped_rows'][] = "Row {$rowNumber}: duplicate — a record with the same unique value already exists.";
                    } else {
                        Log::error('Tenant CSV import row failed.', ['entity' => $entity, 'row' => $rowNumber, 'exception' => $exception]);
                        $result['errors']++;
                        $result['row_errors'][] = "Row {$rowNumber}: database rejected this row; no record was imported.";
                    }
                } catch (Throwable $exception) {
                    Log::error('Tenant CSV import row failed.', ['entity' => $entity, 'row' => $rowNumber, 'exception' => $exception]);
                    $result['errors']++;
                    $result['row_errors'][] = "Row {$rowNumber}: import failed unexpectedly; check the application log.";
                }
            }
        } finally {
            fclose($stream);
        }

        return $result;
    }

    /**
     * @param  list<string>  $headers
     * @param  array{label: string, module: string, headers: list<string>, required: list<string>, defaults: array<string, string>}  $definition
     * @return list<string>
     */
    private function headerErrors(array $headers, array $definition): array
    {
        $errors = [];
        $duplicates = array_keys(array_filter(array_count_values($headers), fn (int $count) => $count > 1));

        if ($duplicates !== []) {
            $errors[] = 'duplicate column names: '.implode(', ', $duplicates).'.';
        }

        $unknown = array_values(array_diff($headers, $definition['headers']));
        if ($unknown !== []) {
            $errors[] = 'unsupported column names: '.implode(', ', $unknown).'.';
        }

        $missing = array_values(array_diff($definition['required'], $headers));
        if ($missing !== []) {
            $errors[] = 'required columns missing: '.implode(', ', $missing).'.';
        }

        return $errors;
    }

    /**
     * @param  list<string>  $headers
     */
    private function headerMismatchHint(array $headers, string $entity): ?string
    {
        $selectedDefinition = $this->catalog->get($entity);

        foreach ($this->catalog->forPlan(tenant('plan') ?: 'complete') as $key => $definition) {
            if ($key === $entity) {
                continue;
            }

            $inputIdentities = array_map(fn (string $header) => $this->headerIdentity($header), $headers);
            $matchedHeaders = array_values(array_filter(
                $definition['headers'],
                fn (string $header) => in_array($this->headerIdentity($header), $inputIdentities, true)
            ));
            $distinctiveHeaders = array_diff($matchedHeaders, $selectedDefinition['headers']);
            $headerCoverage = count($matchedHeaders) / count($definition['headers']);
            $requiredHeadersPresent = array_diff($definition['required'], $headers) === [];
            $isStrongMatch = ($headerCoverage >= 0.65 && count($distinctiveHeaders) >= 3)
                || ($requiredHeadersPresent && $headerCoverage >= 0.8 && count($distinctiveHeaders) >= 2);

            if (! $isStrongMatch) {
                continue;
            }

            $hint = "These columns look like a {$definition['label']} CSV. Select {$definition['label']} as the data type and use its template. No rows were imported under the selected data type.";

            if ($key === 'crm_campaigns' && in_array('owner_id', $headers, true)) {
                $hint .= ' Remove unsupported owner_id because ownership is assigned to the current tenant admin.';
            }

            return $hint;
        }

        return null;
    }

    private function headerIdentity(string $header): string
    {
        return match ($header) {
            'name', 'full_name' => 'person_name',
            'account_name', 'company_name', 'company_code' => 'company_reference',
            'whatsapp', 'whatsapp_no' => 'whatsapp',
            'designation', 'position' => 'designation',
            default => $header,
        };
    }

    /**
     * @param  list<mixed>  $values
     */
    private function isBlankRow(array $values): bool
    {
        return $values === [null] || count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importRow(string $entity, array $row, User $admin): ?string
    {
        return match ($entity) {
            'support_companies' => $this->importSupportCompany($row),
            'support_contacts' => $this->importSupportContact($row),
            'support_tickets' => $this->importSupportTicket($row, $admin),
            'crm_leads' => $this->importCrmLead($row, $admin),
            'crm_accounts' => $this->importCrmAccount($row, $admin),
            'crm_contacts' => $this->importCrmContact($row, $admin),
            'crm_deals' => $this->importCrmDeal($row, $admin),
            'crm_campaigns' => $this->importCrmCampaign($row, $admin),
            default => throw new DomainException('Unknown import type.'),
        };
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importSupportCompany(array $row): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $this->booleanValue($data['is_active'] ?? null, true);

        if (Company::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return 'Support company name already exists.';
        }

        $this->companies->createWithCode($data);

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importSupportContact(array $row): ?string
    {
        $row['is_primary'] = $this->normalizeBoolean($row['is_primary'] ?? null);
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'company_name' => ['required', 'string', 'max:150'],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'product_role' => ['nullable', Rule::in(Contact::PRODUCT_ROLES)],
            'preferred_channel' => ['nullable', Rule::in(Contact::CHANNELS)],
            'is_primary' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $company = Company::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['company_name'])])->first();

        if (! $company) {
            throw new DomainException('company_name does not match a Support company in this tenant.');
        }

        if (Contact::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->exists()) {
            return 'Support contact email already exists.';
        }

        $this->contacts->create([
            'company_id' => $company->company_id,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'whatsapp_no' => $data['whatsapp_no'] ?? null,
            'position' => $data['position'] ?? null,
            'department' => $data['department'] ?? null,
            'business_name' => $data['business_name'] ?? null,
            'product_role' => $data['product_role'] ?? 'end_user',
            'preferred_channel' => $data['preferred_channel'] ?? 'email',
            'is_primary' => $this->booleanValue($data['is_primary'] ?? null, false),
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ]);

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importSupportTicket(array $row, User $admin): ?string
    {
        $data = $this->validated($row, [
            'company_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:190'],
            'topic' => ['nullable', Rule::in(Ticket::TOPICS)],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
        ]);
        $company = Company::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['company_name'])])->first();

        if (! $company) {
            throw new DomainException('company_name does not match a Support company in this tenant.');
        }

        $contact = Contact::query()
            ->active()
            ->where('company_id', $company->company_id)
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['contact_email'])])
            ->first();

        if (! $contact) {
            throw new DomainException('contact_email must match a Support contact belonging to the selected company.');
        }

        if (Ticket::query()->where('company_id', $company->company_id)
            ->where('contact_id', $contact->contact_id)
            ->where('title', $data['title'])
            ->where('description', $data['description'] ?? null)
            ->exists()) {
            return 'a Support ticket with this company, contact, title, and description already exists.';
        }

        $ticket = $this->tickets->createWithNumber([
            'company_id' => $company->company_id,
            'contact_id' => $contact->contact_id,
            'assigned_to' => $admin->user_id,
            'topic' => $data['topic'] ?? 'query',
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'open',
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_at' => $data['due_at'] ?? null,
        ]);
        $this->tickets->recordAssignment($ticket, null, $admin->user_id, $admin->user_id, 'Assigned during CSV import');

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importCrmLead(array $row, User $admin): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'source' => ['nullable', 'string', 'max:60'],
            'campaign' => ['nullable', 'string', 'max:150'],
            'score' => ['nullable', 'integer', 'between:0,100'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $sourceId = $this->crmSourceId($data['source'] ?? null);
        $campaignId = $this->crmCampaignId($data['campaign'] ?? null);

        if (! empty($data['email']) && CrmLead::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->exists()) {
            return 'CRM lead email already exists.';
        }

        if (empty($data['email']) && CrmLead::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])
            ->whereRaw('LOWER(COALESCE(company_name, ?)) = ?', ['', mb_strtolower($data['company_name'] ?? '')])->exists()) {
            return 'CRM lead with this name and company already exists.';
        }

        $this->crmLeads->create([
            'name' => $data['name'],
            'company_name' => $data['company_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'crm_source_id' => $sourceId,
            'crm_campaign_id' => $campaignId,
            'status' => 'new',
            'score' => (int) ($data['score'] ?? 0),
            'owner_id' => $admin->user_id,
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ]);

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importCrmAccount(array $row, User $admin): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'name' => ['required', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url:http,https', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (CrmAccount::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return 'CRM account name already exists.';
        }

        $this->crmAccounts->create(array_merge($data, [
            'owner_id' => $admin->user_id,
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ]));

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importCrmContact(array $row, User $admin): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'account_name' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $account = $this->crmAccountByName($data['account_name']);

        if (! $account) {
            throw new DomainException('account_name does not match a CRM account in this tenant.');
        }

        $duplicate = CrmContact::query()->where('crm_account_id', $account->crm_account_id);
        if (! empty($data['email'])) {
            $duplicate->whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])]);
        } else {
            $duplicate->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])]);
        }

        if ($duplicate->exists()) {
            return 'CRM contact already exists for this account.';
        }

        $this->crmContacts->create([
            'crm_account_id' => $account->crm_account_id,
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'owner_id' => $admin->user_id,
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ]);

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importCrmDeal(array $row, User $admin): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'name' => ['required', 'string', 'max:150'],
            'account_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'stage' => ['nullable', Rule::in(CrmDeal::OPEN_STAGES)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'chance' => ['nullable', 'integer', 'between:0,100'],
            'expected_close' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $account = $this->crmAccountByName($data['account_name']);

        if (! $account) {
            throw new DomainException('account_name does not match a CRM account in this tenant.');
        }

        $contactId = null;
        if (! empty($data['contact_email'])) {
            $contact = CrmContact::query()->active()->where('crm_account_id', $account->crm_account_id)
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['contact_email'])])->first();

            if (! $contact) {
                throw new DomainException('contact_email must match a CRM contact belonging to the selected account.');
            }
            $contactId = $contact->crm_contact_id;
        }

        if (CrmDeal::query()->where('crm_account_id', $account->crm_account_id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return 'CRM deal with this name already exists for the account.';
        }

        $stage = $data['stage'] ?? 'qualified';
        $this->dealStages->create([
            'name' => $data['name'],
            'crm_account_id' => $account->crm_account_id,
            'crm_contact_id' => $contactId,
            'stage' => $stage,
            'amount' => $data['amount'] ?? 0,
            'chance' => $data['chance'] ?? CrmDeal::STAGE_CHANCE[$stage],
            'expected_close' => $data['expected_close'] ?? null,
            'owner_id' => $admin->user_id,
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ], $admin);

        return null;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function importCrmCampaign(array $row, User $admin): ?string
    {
        $row['is_active'] = $this->normalizeBoolean($row['is_active'] ?? null);
        $data = $this->validated($row, [
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['nullable', Rule::in(CrmCampaign::CHANNELS)],
            'status' => ['nullable', Rule::in(CrmCampaign::STATUSES)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (CrmCampaign::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return 'CRM campaign name already exists.';
        }

        $this->crmCampaigns->create(array_merge($data, [
            'channel' => $data['channel'] ?? 'email',
            'status' => $data['status'] ?? 'planned',
            'budget' => $data['budget'] ?? 0,
            'owner_id' => $admin->user_id,
            'is_active' => $this->booleanValue($data['is_active'] ?? null, true),
        ]));

        return null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, array<mixed>|string>  $rules
     * @return array<string, mixed>
     */
    private function validated(array $input, array $rules): array
    {
        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            throw new DomainException(collect($validator->errors()->all())->implode(' '));
        }

        return $validator->validated();
    }

    private function crmSourceId(?string $name): ?int
    {
        if ($name === null) {
            return null;
        }

        $source = CrmSource::query()->active()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if (! $source) {
            throw new DomainException('source must match an active CRM source in this tenant.');
        }

        return $source->crm_source_id;
    }

    private function crmCampaignId(?string $name): ?int
    {
        if ($name === null) {
            return null;
        }

        $campaign = CrmCampaign::query()->active()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if (! $campaign) {
            throw new DomainException('campaign must match an active CRM campaign in this tenant.');
        }

        return $campaign->crm_campaign_id;
    }

    private function crmAccountByName(string $name): ?CrmAccount
    {
        $accounts = CrmAccount::query()->active()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->limit(2)->get();

        if ($accounts->count() > 1) {
            throw new DomainException('account_name matches more than one CRM account; use a unique account name.');
        }

        return $accounts->first();
    }

    private function normalizeBoolean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match (mb_strtolower($value)) {
            'true', 'yes', '1' => '1',
            'false', 'no', '0' => '0',
            default => $value,
        };
    }

    private function booleanValue(mixed $value, bool $default): bool
    {
        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true)
            && (str_contains(mb_strtolower($exception->getMessage()), 'duplicate')
                || str_contains(mb_strtolower($exception->getMessage()), 'unique'));
    }
}
