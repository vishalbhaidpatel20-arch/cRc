<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** "Where am I?": the path above every page and the highlighted header link. */
class BreadcrumbTest extends TestCase
{
    use RefreshDatabase;

    private function crumbs(string $html): string
    {
        return Str::between($html, '<nav id="crumbs"', '</nav>');
    }

    public function test_a_ticket_shows_its_company_and_contact_on_the_way_back(): void
    {
        $company = Company::factory()->create(['name' => 'Acme Traders']);
        $contact = Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Neha Kapoor']);
        $ticket = Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'ticket_no' => 'TKT-0777']);

        $html = $this->actingAs(User::factory()->admin()->create())->get(route('tickets.show', $ticket))->assertOk()->getContent();
        $path = $this->crumbs($html);

        $this->assertMatchesRegularExpression('/Dashboard.*Companies.*Acme Traders.*Neha Kapoor.*<span aria-current="page">TKT-0777<\/span>/s', $path);
        $this->assertStringContainsString('href="'.route('companies.show', $company).'"', $path);
        $this->assertStringContainsString('href="'.route('contacts.show', $contact).'"', $path);
    }

    public function test_list_pages_name_themselves_and_the_dashboard_has_no_path(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            route('companies.index') => 'Companies',
            route('tickets.index', ['status' => 'waiting']) => 'Waiting',
            route('admin.progress') => 'Team progress',
        ] as $url => $current) {
            $this->assertStringContainsString('<span aria-current="page">'.$current.'</span>', $this->crumbs($this->get($url)->assertOk()->getContent()));
        }

        $this->assertStringNotContainsString('<ol>', $this->crumbs($this->get(route('admin.dashboard'))->getContent()));
    }

    public function test_the_sidebar_marks_the_section_being_viewed(): void
    {
        $company = Company::factory()->create();

        $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.show', $company))->assertOk()->getContent();
        // The page links now live in the left panel: <a class="side-row active" ...><span>icon</span><span class="side-label">Name</span></a>
        $row = fn (string $label) => Str::of($html)->match('/<a [^>]*class="side-row[^"]*"[^>]*>(?:(?!<\/a>).)*?'.$label.'<\/span>\s*<\/a>/s')->toString();

        $this->assertStringContainsString('class="side-row active"', $row('Companies'));
        $this->assertStringContainsString('aria-current="true"', $row('Companies'));
        $this->assertStringNotContainsString('active', $row('Contacts'));
        $this->assertStringNotContainsString('class="side-row', Str::of($html)->before('<aside id="side-menu"'));   // none left in the header
    }
}
