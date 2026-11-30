<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The extra filters on the Companies and Contacts lists. */
class ListFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function names(string $route, array $query, string $key, string $column): array
    {
        return $this->actingAs($this->admin)->get(route($route, $query))->assertOk()
            ->viewData($key)->pluck($column)->all();
    }

    public function test_companies_filter_by_city_and_industry(): void
    {
        Company::factory()->create(['name' => 'A Co', 'city' => 'Surat', 'industry' => 'Textile']);
        Company::factory()->create(['name' => 'B Co', 'city' => 'Surat', 'industry' => 'Food']);
        Company::factory()->create(['name' => 'C Co', 'city' => 'Pune', 'industry' => 'Textile']);
        $list = fn (array $q) => $this->names('companies.index', $q, 'companies', 'name');

        $this->assertSame(['A Co', 'B Co'], $list(['city' => 'Surat']));
        $this->assertSame(['A Co', 'C Co'], $list(['industry' => 'Textile']));
        $this->assertSame(['A Co'], $list(['city' => 'Surat', 'industry' => 'Textile']));
        $this->assertSame(['A Co', 'B Co', 'C Co'], $list(['city' => '', 'industry' => '']));
        $this->get(route('companies.index'))->assertSee('All cities')->assertSee('All industries')->assertSee('<option value="Pune"', false);
    }

    public function test_an_agents_dropdowns_only_name_places_of_companies_they_can_see(): void
    {
        $agent = User::factory()->agent()->create();
        $mine = Company::factory()->create(['city' => 'Surat', 'industry' => 'Textile']);
        Company::factory()->create(['city' => 'Hidden City', 'industry' => 'Hidden Trade']);
        $this->workAt($agent, $mine);

        $this->actingAs($agent)->get(route('companies.index'))->assertOk()
            ->assertSee('<option value="Surat"', false)->assertDontSee('Hidden City')->assertDontSee('Hidden Trade');
    }

    public function test_contacts_filter_by_phone_or_whatsapp_number_and_by_email(): void
    {
        Contact::factory()->create(['full_name' => 'Asha', 'phone' => '9800011111', 'whatsapp_no' => null, 'email' => 'asha@alpha.example']);
        Contact::factory()->create(['full_name' => 'Bina', 'phone' => '9700022222', 'whatsapp_no' => '9800033333', 'email' => 'bina@beta.example']);
        $list = fn (array $q) => $this->names('contacts.index', $q, 'contacts', 'full_name');

        $this->assertSame(['Asha', 'Bina'], $list(['phone' => '98000']));
        $this->assertSame(['Bina'], $list(['phone' => '22222']));
        $this->assertSame(['Asha'], $list(['email' => '@alpha']));
        $this->assertSame([], $list(['email' => '%']));   // a typed % is just a character
    }

    public function test_contacts_filter_by_when_they_were_last_contacted(): void
    {
        foreach (['Anil' => now()->subMinutes(5), 'Bela' => now()->subDays(3), 'Chetan' => now()->subDays(20), 'Dipa' => now()->subDays(90), 'Esha' => null] as $name => $at) {
            $contact = Contact::factory()->create(['full_name' => $name]);
            DB::table('contacts')->where('contact_id', $contact->contact_id)->update(['last_contacted_at' => $at]);
        }
        $list = fn (string $choice) => $this->names('contacts.index', ['contacted' => $choice], 'contacts', 'full_name');

        $this->assertSame(['Anil'], $list('today'));
        $this->assertSame(['Anil', 'Bela'], $list('week'));
        $this->assertSame(['Anil', 'Bela', 'Chetan'], $list('month'));
        $this->assertSame(['Dipa'], $list('older'));
        $this->assertSame(['Esha'], $list('never'));
        $this->assertCount(5, $list('nonsense'));   // an unknown choice filters nothing
    }
}
