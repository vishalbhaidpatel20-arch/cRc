<?php

namespace App\Http\Controllers;

use App\Support\DeskPage;
use Inertia\Response;

/**
 * The CRM Desk dashboard (GET /crm, everyone signed in). The CRM is a SEPARATE module that will get its own companies
 * and contacts, never the support desk's (user's request). Nothing is built yet, so this page shows SAMPLE data only:
 * fixed made-up values below, no tables, no queries, nothing saved. Replace this with real data when the CRM is built.
 */
class CrmDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return DeskPage::render('crm.dashboard', self::sample());
    }

    /** Made-up values for the preview (no real people or companies). */
    public static function sample(): array
    {
        return [
            // KPI cards: value, change against last month (in %), and a small trend line (oldest first).
            'kpis' => [
                ['label' => 'Leads', 'value' => '48', 'hint' => '9 new this week', 'trend' => 12, 'tone' => '#5B4BDB', 'spark' => [18, 22, 20, 27, 31, 29, 36, 48],
                    'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>'],
                ['label' => 'Open deals', 'value' => '17', 'hint' => '4 closing this month', 'trend' => 6, 'tone' => '#1d6fc4', 'spark' => [11, 12, 14, 13, 15, 16, 15, 17],
                    'icon' => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>'],
                ['label' => 'Pipeline value', 'value' => '₹28.4 L', 'hint' => 'weighted ₹11.2 L', 'trend' => 18, 'tone' => '#0b7a4b', 'spark' => [14, 16, 15, 19, 22, 21, 25, 28],
                    'icon' => '<path d="M6 3h12"/><path d="M6 8h12"/><path d="m6 13 8.5 8"/><path d="M6 13h3"/><path d="M9 13c6.667 0 6.667-10 0-10"/>'],
                ['label' => 'Win rate', 'value' => '32%', 'hint' => '6 won of 19 closed', 'trend' => -3, 'tone' => '#c27c0e', 'spark' => [36, 35, 37, 34, 33, 35, 33, 32],
                    'icon' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>'],
            ],
            'funnel' => [
                ['label' => 'Leads', 'count' => 48, 'amount' => null, 'color' => '#8b9cf4'],
                ['label' => 'Qualified', 'count' => 26, 'amount' => 3920000, 'color' => '#6d7cf0'],
                ['label' => 'Proposal', 'count' => 11, 'amount' => 2840000, 'color' => '#5B4BDB'],
                ['label' => 'Negotiation', 'count' => 6, 'amount' => 1650000, 'color' => '#4535b8'],
                ['label' => 'Won', 'count' => 4, 'amount' => 980000, 'color' => '#0b7a4b'],
            ],
            'sources' => [
                ['label' => 'Website', 'value' => 18, 'color' => '#2f80ed'],
                ['label' => 'Referral', 'value' => 12, 'color' => '#10b981'],
                ['label' => 'Campaign', 'value' => 10, 'color' => '#e64980'],
                ['label' => 'Cold call', 'value' => 8, 'color' => '#f0a23b'],
            ],
            'leads' => [
                ['name' => 'Sample Lead One', 'company' => 'Example Foods', 'source' => 'Website', 'status' => 'New', 'score' => 82, 'added' => '2h ago'],
                ['name' => 'Sample Lead Two', 'company' => 'Demo Logistics', 'source' => 'Referral', 'status' => 'Contacted', 'score' => 67, 'added' => 'Today'],
                ['name' => 'Sample Lead Three', 'company' => 'Test Textiles', 'source' => 'Campaign', 'status' => 'Qualified', 'score' => 91, 'added' => 'Yesterday'],
                ['name' => 'Sample Lead Four', 'company' => 'Placeholder Pharma', 'source' => 'Cold call', 'status' => 'New', 'score' => 45, 'added' => '2 days ago'],
                ['name' => 'Sample Lead Five', 'company' => 'Mock Motors', 'source' => 'Website', 'status' => 'Contacted', 'score' => 58, 'added' => '3 days ago'],
            ],
            'deals' => [
                ['name' => 'Annual licence renewal', 'company' => 'Example Foods', 'stage' => 'Negotiation', 'amount' => 650000, 'chance' => 80, 'close' => '12 Dec'],
                ['name' => 'New branch setup', 'company' => 'Demo Logistics', 'stage' => 'Proposal', 'amount' => 420000, 'chance' => 55, 'close' => '20 Dec'],
                ['name' => 'Payroll add-on', 'company' => 'Test Textiles', 'stage' => 'Qualified', 'amount' => 180000, 'chance' => 30, 'close' => '8 Jan'],
            ],
            // Today's agenda: meetings, calls and tasks in one time line.
            'agenda' => [
                ['time' => '10:15', 'kind' => 'Call', 'title' => 'Call with Sample Lead Two', 'note' => 'Interested, wants a demo', 'color' => '#10b981'],
                ['time' => '11:40', 'kind' => 'Call', 'title' => 'Call with Sample Lead Four', 'note' => 'No answer, try again', 'color' => '#10b981'],
                ['time' => '13:00', 'kind' => 'Task', 'title' => 'Send the price list', 'note' => 'Example Foods', 'color' => '#f0a23b'],
                ['time' => '15:00', 'kind' => 'Meeting', 'title' => 'Product demo', 'note' => 'Example Foods · online', 'color' => '#5B4BDB'],
                ['time' => '17:30', 'kind' => 'Task', 'title' => 'Prepare the demo account', 'note' => 'Overdue since yesterday', 'color' => '#d94b4b'],
            ],
            'activity' => ['tasks' => 12, 'tasks_late' => 3, 'meetings' => 6, 'calls' => 14],
            'campaigns' => [
                ['name' => 'Year-end offer', 'channel' => 'Email', 'sent' => 1200, 'opened' => 540, 'replies' => 86, 'color' => '#e64980'],
                ['name' => 'New module launch', 'channel' => 'WhatsApp', 'sent' => 600, 'opened' => 450, 'replies' => 54, 'color' => '#10b981'],
                ['name' => 'Webinar invite', 'channel' => 'Email', 'sent' => 900, 'opened' => 310, 'replies' => 27, 'color' => '#2f80ed'],
            ],
        ];
    }
}
