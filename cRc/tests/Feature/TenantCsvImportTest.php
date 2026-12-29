<?php

namespace Tests\Feature\TenantCsvImportTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\CrmAccount;
use App\Models\CrmCampaign;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TenantImportCatalog;
use App\Services\TenantImportPendingUpload;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Stancl\Tenancy\Events\TenantCreated;

function withTenantContext(string $plan, \Closure $callback): mixed
{
    Event::fake([TenantCreated::class]);
    $bootstrappers = config('tenancy.bootstrappers');
    $tenant = Tenant::create([
        'name' => 'CSV import test tenant',
        'status' => Tenant::STATUS_ACTIVE,
        'plan' => $plan,
    ]);
    $tenant->createDomain('csv-'.strtolower(str_replace('-', '', $tenant->id)).'.localhost');
    config(['tenancy.bootstrappers' => []]);
    URL::forceRootUrl('http://'.$tenant->domains()->first()->domain);

    try {
        return $callback($tenant);
    } finally {
        tenancy()->end();
        URL::forceRootUrl('http://localhost');
        config(['tenancy.bootstrappers' => $bootstrappers]);
    }
}

function reviewAndImportCsv(User $admin, string $entity, string $filename, string $csv, ?string $proposedEntity = null): TestResponse
{
    $proposedEntity ??= $entity;
    config(['services.gemini.api_key' => 'fake-test-key']);
    $headers = [];
    foreach (preg_split('/\r\n|\n|\r/', $csv) ?: [] as $line) {
        if (trim($line) !== '') {
            $headers = str_getcsv($line);
            break;
        }
    }
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($headers[0] ?? ''));
    $allowedHeaders = app(TenantImportCatalog::class)->get($proposedEntity)['headers'];
    $mappings = [];
    foreach ($headers as $sourceIndex => $sourceHeader) {
        $sourceHeader = strtolower(trim((string) $sourceHeader));
        $mappings[] = [
            'source_index' => $sourceIndex,
            'target_column' => in_array($sourceHeader, $allowedHeaders, true) ? $sourceHeader : 'ignore',
        ];
    }
    Http::swap(new Factory);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'entity_id' => $proposedEntity,
                            'column_mappings' => $mappings,
                        ], JSON_THROW_ON_ERROR),
                    ]],
                ],
            ]],
        ]),
    ]);

    $analysis = test()->actingAs($admin)->post(route('setup.import.analyze'), [
        'entity' => $entity,
        'file' => UploadedFile::fake()->createWithContent($filename, $csv),
    ])->assertRedirect(route('setup.import.index'))
        ->assertSessionHas('import_review');
    $token = $analysis->getSession()->get('import_review')['token'];

    $confirmation = test()->actingAs($admin)->post(route('setup.import.confirm'), [
        'entity' => $entity,
        'token' => $token,
    ]);
    if ($confirmation->getSession()->get('import_result') === null) {
        app(TenantImportPendingUpload::class)->delete($admin, $token);
    }

    return $confirmation;
}

test('the Vue importer only sends entities included in the tenant plan', function () {
    $admin = User::factory()->admin()->create();
    withTenantContext('support', function () use ($admin) {
        $page = test()->actingAs($admin)->get(route('setup.import.index'))->assertOk()
            ->assertViewHas('page.component', 'Setup/Import');
        $entities = collect($page->viewData('page')['props']['model']['entitiesRows2'])->pluck('key2');
        expect($entities)->toContain('support_companies')->not->toContain('crm_accounts');
    });
});

test('only tenant admins can open the importer and only their plan types are offered', function () {
    test()->get('http://localhost/setup/import')->assertRedirect(route('login'));

    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        test()->actingAs($admin)
            ->get(route('setup'))
            ->assertOk()
            ->assertSee('href="'.route('setup.import.index').'"', false)
            ->assertSee('Import');

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('Support companies')
            ->assertSee('Support contacts')
            ->assertSee('Support tickets')
            ->assertSee('value="support_companies"', false)
            ->assertDontSee('value="crm_accounts"', false);

        test()->get(route('setup.import.template', 'crm_accounts'))->assertNotFound();
        test()->get('http://localhost/setup/import')->assertNotFound();
    });

    test()->actingAs($admin)
        ->get('http://localhost/setup')
        ->assertOk()
        ->assertDontSee('href="'.route('setup.import.index').'"', false);
    test()->get('http://localhost/setup/import')->assertNotFound();
});

test('agents are denied and CRM tenants cannot import Support entities', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();

    withTenantContext('crm', function () use ($agent, $admin) {
        test()->actingAs($agent)
            ->get(route('setup'))
            ->assertOk()
            ->assertDontSee('href="'.route('setup.import.index').'"', false);
        test()->actingAs($agent)->get(route('setup.import.index'))->assertForbidden();

        test()->actingAs($admin)
            ->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('CRM leads')
            ->assertSee('CRM campaigns')
            ->assertSee('value="crm_leads"', false)
            ->assertDontSee('value="support_companies"', false);

        test()->get(route('setup.import.template', 'support_companies'))->assertNotFound();
        test()->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nSupport Co\n"),
        ])->assertSessionHasErrors('entity');
    });
});

test('support companies generate their codes, default active, and skip duplicate rows without overwriting', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        $csv = "\n\xEF\xBB\xBFname,industry,email,phone,city,is_active\n\nNorthwind,Software,,,Seattle,1\nNorthwind,Other,,,Boston,0\nDefault Active,,,,,\n";
        reviewAndImportCsv($admin, 'support_companies', 'companies.csv', $csv)
            ->assertRedirect(route('setup.import.index'))
            ->assertSessionHas('import_result', function (array $result): bool {
                return $result['imported'] === 2 && $result['skipped'] === 1 && $result['errors'] === 0;
            });

        expect(Company::query()->count())->toBe(2)
            ->and(Company::query()->first()->name)->toBe('Northwind');
        expect(str_starts_with(Company::query()->where('name', 'Northwind')->first()->company_code, 'CMP'))->toBeTrue()
            ->and(Company::query()->where('name', 'Northwind')->first()->is_active)->toBeTrue()
            ->and(Company::query()->where('name', 'Default Active')->first()->is_active)->toBeTrue();
    });
});

test('support and CRM imports keep company and contact records in separate models', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('complete', function () use ($admin) {
        reviewAndImportCsv($admin, 'support_companies', 'support.csv', "name\nShared Name\n");
        reviewAndImportCsv($admin, 'support_contacts', 'support-contacts.csv', "company_name,full_name,email\nShared Name,Support Person,support@example.test\n")
            ->assertRedirect()->assertSessionHas('import_result', fn (array $result) => $result['imported'] === 1);
        reviewAndImportCsv($admin, 'crm_accounts', 'crm.csv', "name\nShared Name\n");
        reviewAndImportCsv($admin, 'crm_contacts', 'crm-contacts.csv', "account_name,name,email\nShared Name,CRM Person,crm@example.test\n")
            ->assertRedirect()->assertSessionHas('import_result', fn (array $result) => $result['imported'] === 1);

        expect(Company::query()->count())->toBe(1)
            ->and(Contact::query()->count())->toBe(1)
            ->and(CrmAccount::query()->count())->toBe(1)
            ->and(CrmContact::query()->count())->toBe(1);
    });
});

test('tickets and CRM records resolve only through their own module and use tenant-admin defaults', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('complete', function () use ($admin) {
        $import = fn (string $entity, string $filename, string $csv) => reviewAndImportCsv($admin, $entity, $filename, $csv)
            ->assertRedirect(route('setup.import.index'));

        $import('support_companies', 'support.csv', "name\nSeparate Co\n");
        $import('support_contacts', 'support-contacts.csv', "company_name,full_name,email\nSeparate Co,Support Person,support@example.test\n");
        $import('support_tickets', 'tickets.csv', "company_name,contact_email,title\nSeparate Co,SUPPORT@example.test,Help request\nSeparate Co,SUPPORT@example.test,Help request\n")
            ->assertSessionHas('import_result', fn (array $result) => $result['imported'] === 1 && $result['skipped'] === 1);

        $ticket = Ticket::query()->firstOrFail();
        expect($ticket->assigned_to)->toBe($admin->user_id)
            ->and($ticket->assignments()->count())->toBe(1);

        $import('crm_accounts', 'crm-accounts.csv', "name\nSeparate Co\n");
        $import('crm_contacts', 'crm-contacts.csv', "account_name,name,email\nSeparate Co,CRM Person,crm@example.test\n");
        $import('crm_campaigns', 'crm-campaigns.csv', "name\nLaunch\n");
        $import('crm_leads', 'crm-leads.csv', "name,company_name,email,source,campaign\nProspect,Separate Co,prospect@example.test,Website,Launch\n");
        $import('crm_deals', 'crm-deals.csv', "name,account_name,contact_email\nRenewal,Separate Co,crm@example.test\n");

        $lead = CrmLead::query()->firstOrFail();
        $deal = CrmDeal::query()->firstOrFail();
        $campaign = CrmCampaign::query()->firstOrFail();

        expect($lead->owner_id)->toBe($admin->user_id)
            ->and($lead->is_active)->toBeTrue()
            ->and($lead->crm_campaign_id)->not->toBeNull()
            ->and($deal->owner_id)->toBe($admin->user_id)
            ->and($deal->stage)->toBe('qualified')
            ->and((float) $deal->amount)->toBe(0.0)
            ->and($deal->is_active)->toBeTrue()
            ->and($campaign->channel)->toBe('email')
            ->and($campaign->status)->toBe('planned')
            ->and((float) $campaign->budget)->toBe(0.0)
            ->and($campaign->is_active)->toBeTrue()
            ->and(CrmAccount::query()->firstOrFail()->is_active)->toBeTrue()
            ->and(CrmContact::query()->firstOrFail()->is_active)->toBeTrue()
            ->and($deal->stageHistory()->count())->toBe(1)
            ->and(Company::query()->count())->toBe(1)
            ->and(CrmAccount::query()->count())->toBe(1);
    });
});

test('malformed CSV headers and invalid row relationships are reported without importing', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        reviewAndImportCsv($admin, 'support_contacts', 'bad-headers.csv', "company_name,name\nS1,Person\n")
            ->assertRedirect()->assertSessionHasErrors('mapping')
            ->assertSessionMissing('import_result');

        reviewAndImportCsv($admin, 'support_contacts', 'bad-row.csv', "company_name,full_name,email\nUNKNOWN,Person,person@example.test\n")
            ->assertRedirect()->assertSessionHas('import_result', function (array $result): bool {
                return $result['imported'] === 0 && $result['errors'] === 1
                    && str_contains($result['row_errors'][0], 'company_name does not match');
            });

        expect(Contact::query()->count())->toBe(0);
    });
});

test('every downloadable template header is accepted by the selected importer', function () {
    $admin = User::factory()->admin()->create();
    $catalog = app(TenantImportCatalog::class);

    withTenantContext('complete', function () use ($admin, $catalog) {
        foreach ($catalog->forPlan('complete') as $entity => $definition) {
            $template = test()->actingAs($admin)
                ->get(route('setup.import.template', $entity))
                ->assertOk()
                ->streamedContent();

            expect(str_getcsv(trim($template)))->toBe($definition['headers']);

            reviewAndImportCsv($admin, $entity, "{$entity}.csv", $template)
                ->assertRedirect()->assertSessionHas('import_result', function (array $result) use ($definition, $entity): bool {
                    return $result['entity_key'] === $entity
                        && $result['expected_headers'] === $definition['headers']
                        && $result['imported'] === 0
                        && $result['errors'] === 0;
                });
        }
    });
});

test('selected type and expected headers persist and mismatched campaign CSV is rejected with a hint', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('complete', function () use ($admin) {
        $headers = 'name, industry, email, phone, city, is_active';
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.txt', "name\nExample\n"),
        ])->assertRedirect()->assertSessionHasErrors('file');

        $page = test()->withCookie(config('session.cookie'), session()->getId())->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('aria-describedby="import-file-error"', false)
            ->assertDontSee('The file was not imported.')
            ->assertSee('Selected data type: Support companies')
            ->assertSee('Expected CSV headers:')
            ->assertSee($headers)
            ->assertSee('<option value="support_companies" selected>', false);
        expect(substr_count($page->getContent(), 'Choose a file with the .csv extension.'))->toBe(1);

        config(['services.gemini.api_key' => 'fake-test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'entity_id' => 'crm_campaigns',
                    'column_mappings' => [
                        ['source_index' => 0, 'target_column' => 'channel'],
                        ['source_index' => 1, 'target_column' => 'status'],
                        ['source_index' => 2, 'target_column' => 'starts_on'],
                        ['source_index' => 3, 'target_column' => 'ends_on'],
                        ['source_index' => 4, 'target_column' => 'budget'],
                        ['source_index' => 5, 'target_column' => 'ignore'],
                    ],
                ], JSON_THROW_ON_ERROR)]]]]],
            ]),
        ]);
        $token = null;
        test()->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent(
                'campaigns.csv',
                "channel,status,starts_on,ends_on,budget,owner_id\nemail,planned,2026-01-01,2026-01-31,100,7\n"
            ),
        ])->assertRedirect()
            ->assertSessionHas('import_review', function (array $review) use (&$token): bool {
                $token = $review['token'];

                return $review['entity_key'] === 'crm_campaigns';
            });

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('AI-proposed target:')
            ->assertSee('CRM campaigns')
            ->assertSee('channel')
            ->assertSee('starts_on')
            ->assertSee('<option value="crm_campaigns" selected>', false);

        test()->post(route('setup.import.preview'), [
            'entity' => 'support_companies',
            'token' => $token,
            'mapping' => ['ignore', 'ignore', 'ignore', 'ignore', 'ignore', 'ignore'],
        ])->assertRedirect()->assertSessionHasErrors('mapping');

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('Selected data type: Support companies')
            ->assertSee($headers)
            ->assertSee('AI-proposed target:')
            ->assertSee('CRM campaigns')
            ->assertSee('Map source columns to required fields:')
            ->assertSee('name')
            ->assertSee('<option value="support_companies" selected>', false);

        expect(Company::query()->count())->toBe(0)
            ->and(CrmCampaign::query()->count())->toBe(0);
        app(TenantImportPendingUpload::class)->delete($admin, $token);
        session()->forget('import_review');
    });
});

test('active flags accept documented boolean values and invalid values are row errors', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        reviewAndImportCsv(
            $admin,
            'support_companies',
            'active.csv',
            "name,is_active\nYes,yes\nOne,1\nTrue,true\nNo,no\nZero,0\nFalse,false\nInvalid,perhaps\n"
        )->assertRedirect()->assertSessionHas('import_result', function (array $result): bool {
            return $result['imported'] === 6 && $result['errors'] === 1
                && str_contains($result['row_errors'][0], 'is active field');
        });

        expect(Company::query()->where('is_active', true)->count())->toBe(3)
            ->and(Company::query()->where('is_active', false)->count())->toBe(3)
            ->and(Company::query()->where('name', 'Invalid')->exists())->toBeFalse();
    });
});

test('source-column mappings preserve row alignment and a corrected mapping is previewed before import', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('complete', function () use ($admin) {
        reviewAndImportCsv($admin, 'crm_accounts', 'account.csv', "name\nMapping Account\n");

        config(['services.gemini.api_key' => 'fake-test-key']);
        Http::swap(new Factory);
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'entity_id' => 'crm_contacts',
                    'column_mappings' => [
                        ['source_index' => 0, 'target_column' => 'name'],
                        ['source_index' => 1, 'target_column' => 'account_name'],
                        ['source_index' => 2, 'target_column' => 'email'],
                        ['source_index' => 3, 'target_column' => 'ignore'],
                    ],
                ], JSON_THROW_ON_ERROR)]]]]],
            ]),
        ]);

        $token = null;
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'crm_contacts',
            'file' => UploadedFile::fake()->createWithContent(
                'contacts.csv',
                "Email,Account,Contact,Ignore\nalice@example.test,Mapping Account,Alice Example,KEEP-A\nbob@example.test,Mapping Account,Bob Example,KEEP-B\n"
            ),
        ])->assertRedirect()->assertSessionHas('import_review', function (array $review) use (&$token): bool {
            $token = $review['token'];

            return $review['mapping'] === [
                0 => 'name',
                1 => 'account_name',
                2 => 'email',
                3 => 'ignore',
            ];
        });

        test()->post(route('setup.import.preview'), [
            'entity' => 'crm_contacts',
            'token' => $token,
            'mapping' => [
                0 => 'email',
                1 => 'account_name',
                2 => 'name',
                3 => 'ignore',
            ],
        ])->assertRedirect();
        expect(CrmContact::query()->count())->toBe(0);

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('<h4>Transformed preview (first 2 data rows)</h4>', false)
            ->assertSee('<td>alice@example.test</td>', false)
            ->assertSee('Alice Example')
            ->assertSee('<td>bob@example.test</td>', false)
            ->assertSee('Bob Example');
        expect(CrmContact::query()->count())->toBe(0);

        test()->post(route('setup.import.confirm'), [
            'entity' => 'crm_contacts',
            'token' => $token,
        ])->assertRedirect()->assertSessionHas('import_result.imported', 2);

        $alice = CrmContact::query()->where('email', 'alice@example.test')->firstOrFail();
        $bob = CrmContact::query()->where('email', 'bob@example.test')->firstOrFail();
        expect($alice->name)->toBe('Alice Example')
            ->and($bob->name)->toBe('Bob Example')
            ->and($alice->crm_account_id)->toBe($bob->crm_account_id)
            ->and(CrmContact::query()->where('name', 'alice@example.test')->exists())->toBeFalse();
    });
});

test('an unmatched CSV review can be cancelled and its private upload is discarded', function () {
    $admin = User::factory()->admin()->create();
    config(['services.gemini.api_key' => 'fake-test-key']);
    Http::swap(new Factory);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'entity_id' => 'support_companies',
                'column_mappings' => [
                    ['source_index' => 0, 'target_column' => 'ignore'],
                ],
            ], JSON_THROW_ON_ERROR)]]]]],
        ]),
    ]);

    withTenantContext('support', function ($tenant) use ($admin) {
        $analysis = test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('unmatched.csv', "unknown_field\nSome value\n"),
        ])->assertRedirect()->assertSessionHas('import_review');
        $token = $analysis->getSession()->get('import_review')['token'];
        $directory = 'tenant-import-reviews/'.substr(hash('sha256', (string) $tenant->getTenantKey()), 0, 24).'/'.substr(hash('sha256', (string) $admin->getKey()), 0, 24);

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('Cancel and discard CSV');
        expect(Storage::disk('local')->files($directory))->toHaveCount(1);

        test()->post(route('setup.import.cancel'), ['token' => str_repeat('x', 64)])
            ->assertRedirect()
            ->assertSessionHasErrors('token')
            ->assertSessionHas('import_review');
        expect(Storage::disk('local')->files($directory))->toHaveCount(1);

        test()->post(route('setup.import.cancel'), ['token' => $token])
            ->assertRedirect(route('setup.import.index'))
            ->assertSessionMissing('import_review')
            ->assertSessionHas('import_cancelled', 'CSV review cancelled. No data was imported.');

        expect(Storage::disk('local')->files($directory))->toBe([])
            ->and(Company::query()->count())->toBe(0);
    });
});

test('AI review sends aggregate metadata only and import waits for explicit confirmation', function () {
    $admin = User::factory()->admin()->create();
    $customer = 'Private Customer 934871';
    $email = 'private-customer-934871@example.test';
    config(['services.gemini.api_key' => 'fake-test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'entity_id' => 'crm_leads',
                'column_mappings' => [
                    ['source_index' => 0, 'target_column' => 'name'],
                    ['source_index' => 1, 'target_column' => 'email'],
                ],
            ], JSON_THROW_ON_ERROR)]]]]],
        ]),
    ]);

    withTenantContext('crm', function ($tenant) use ($admin, $customer, $email) {
        $token = null;
        $response = test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'crm_leads',
            'file' => UploadedFile::fake()->createWithContent('leads.csv', "name,email\n{$customer},{$email}\n"),
        ])->assertRedirect()->assertSessionHas('import_review', function (array $review) use (&$token): bool {
            $token = $review['token'];

            return $review['entity_key'] === 'crm_leads'
                && $review['row_count'] === 1
                && $review['columns'][0]['non_empty'] === 1;
        });

        expect(CrmLead::query()->count())->toBe(0);
        $sessionContents = json_encode($response->getSession()->all());
        expect($sessionContents)->not->toContain($customer)->not->toContain($email);

        Http::assertSent(function (Request $request) use ($customer, $email): bool {
            $body = $request->data();
            $metadata = $body['contents'][0]['parts'][0]['text'] ?? '';

            return is_string($metadata)
                && str_contains($metadata, '"row_count":1')
                && str_contains($metadata, '"value_types"')
                && ! str_contains($metadata, $customer)
                && ! str_contains($metadata, $email);
        });

        test()->get(route('setup.import.index'))
            ->assertOk()
            ->assertSee('AI-proposed target:')
            ->assertSee('CRM leads')
            ->assertSee('<h4>Transformed preview (1 data row)</h4>', false)
            ->assertSee($customer)
            ->assertSee($email)
            ->assertSee('Confirm mapping and import');
        expect(CrmLead::query()->count())->toBe(0);

        test()->post(route('setup.import.confirm'), [
            'entity' => 'crm_leads',
            'token' => $token,
        ])->assertRedirect()->assertSessionHas('import_result.imported', 1);

        expect(CrmLead::query()->count())->toBe(1);
        $directory = 'tenant-import-reviews/'.substr(hash('sha256', (string) $tenant->getTenantKey()), 0, 24).'/'.substr(hash('sha256', (string) $admin->getKey()), 0, 24);
        expect(Storage::disk('local')->files($directory))->toBe([]);
    });
});

test('a Gemini connection failure appears once above the upload fields', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        config(['services.gemini.api_key' => 'fake-test-key']);
        Http::fake(['*' => Http::failedConnection()]);
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_tickets',
            'file' => UploadedFile::fake()->createWithContent('tickets.csv', "subject\nExample\n"),
        ])->assertRedirect()->assertSessionHasErrors('review')->assertSessionMissing('import_review');

        $page = test()->withCookie(config('session.cookie'), session()->getId())->get(route('setup.import.index'))
            ->assertOk()
            ->assertSeeInOrder(['CSV review unavailable', 'Select your CSV again', 'id="import-file"'], false)
            ->assertDontSee('import-file-error')
            ->assertDontSee('The file was not imported.');
        expect(substr_count($page->getContent(), 'reach Gemini'))->toBe(1);
    });
});

test('AI review errors are actionable and never fall back to importing', function () {
    $admin = User::factory()->admin()->create();

    withTenantContext('support', function () use ($admin) {
        config(['services.gemini.api_key' => null]);
        Http::fake();
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nNo import\n"),
        ])->assertRedirect()->assertSessionHasErrors([
            'review' => 'AI review is unavailable because GEMINI_API_KEY is missing. Add your Gemini API key to the project .env file, then run php artisan config:clear and retry. GEMINI_MODEL is optional and defaults to gemini-3.5-flash-lite. No records were imported.',
        ]);
        Http::assertSentCount(0);
        expect(Company::query()->count())->toBe(0);

        config(['services.gemini.api_key' => 'fake-test-key']);
        Http::swap(new Factory);
        Http::fake(['generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([], 503)]);
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nNo import either\n"),
        ])->assertRedirect()->assertSessionHasErrors(['review' => 'Gemini review failed with HTTP 503. No import was run; retry later or check the Gemini API configuration.']);
        expect(Company::query()->count())->toBe(0);

        Http::swap(new Factory);
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
                'error' => ['status' => 'RESOURCE_EXHAUSTED'],
            ], 429),
        ]);
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nNo quota import\n"),
        ])->assertRedirect()->assertSessionHasErrors(['review' => 'Gemini API rate limit or quota reached. Check your Gemini API quotas and billing, then retry. Wait briefly before retrying. No import was run.']);
        expect(Company::query()->count())->toBe(0);

        Http::swap(new Factory);
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
                'error' => ['status' => 'RESOURCE_EXHAUSTED'],
            ], 429, ['Retry-After' => '30']),
        ]);
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nNo rate-limited import\n"),
        ])->assertRedirect()->assertSessionHasErrors(['review' => 'Gemini API rate limit or quota reached. Check your Gemini API quotas and billing, then retry. Wait 30 seconds before retrying. No import was run.']);
        expect(Company::query()->count())->toBe(0);

        Http::swap(new Factory);
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'entity_id' => 'support_companies',
                    'column_mappings' => [['source_index' => 0, 'target_column' => 'owner_id']],
                ], JSON_THROW_ON_ERROR)]]]]],
            ]),
        ]);
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nNo arbitrary fields\n"),
        ])->assertRedirect()->assertSessionHasErrors(['review' => 'Gemini returned an invalid source-to-target mapping. No import was run; retry the analysis.']);
        expect(Company::query()->count())->toBe(0);
    });
});

test('pending review tokens are isolated by tenant and confirmation rechecks plan permissions', function () {
    $admin = User::factory()->admin()->create();
    $firstTenant = null;
    $token = null;
    config(['services.gemini.api_key' => 'fake-test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/v1beta/models/*:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'entity_id' => 'support_companies',
                'column_mappings' => [
                    ['source_index' => 0, 'target_column' => 'name'],
                ],
            ], JSON_THROW_ON_ERROR)]]]]],
        ]),
    ]);

    withTenantContext('support', function ($tenant) use ($admin, &$firstTenant, &$token) {
        $firstTenant = $tenant;
        test()->actingAs($admin)->post(route('setup.import.analyze'), [
            'entity' => 'support_companies',
            'file' => UploadedFile::fake()->createWithContent('companies.csv', "name\nTenant One\n"),
        ])->assertRedirect()->assertSessionHas('import_review', function (array $review) use (&$token): bool {
            $token = $review['token'];

            return $review['entity_key'] === 'support_companies';
        });
    });

    withTenantContext('support', function () use ($admin, $token) {
        test()->actingAs($admin)->post(route('setup.import.confirm'), [
            'entity' => 'support_companies',
            'token' => $token,
        ])->assertRedirect()->assertSessionHasErrors('token');

        test()->post(route('setup.import.confirm'), [
            'entity' => 'crm_accounts',
            'token' => $token,
        ])->assertSessionHasErrors('entity');

        expect(Company::query()->count())->toBe(0);
    });

    $directory = 'tenant-import-reviews/'.substr(hash('sha256', (string) $firstTenant->getTenantKey()), 0, 24).'/'.substr(hash('sha256', (string) $admin->getKey()), 0, 24);
    Storage::disk('local')->deleteDirectory($directory);
});
