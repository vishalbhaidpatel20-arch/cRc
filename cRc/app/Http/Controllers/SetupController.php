<?php

namespace App\Http\Controllers;

use App\Support\DeskPage;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Setup (GET /setup, the gear icon in the header, everyone signed in): the app's settings in cards by area (user's
 * request, from a screenshot). Most items are placeholders for now ("coming soon", no link); the ones that already exist
 * link to their pages; admin-only pages are listed for admins only (the routes check the role anyway).
 */
class SetupController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $admin = $request->user()->isAdmin();
        $tenantContext = tenancy()->initialized;
        $plan = $tenantContext ? (tenant('plan') ?: 'complete') : 'complete';
        $supportEnabled = ! $tenantContext || in_array($plan, ['support', 'complete'], true);
        // An admin-only page is left out for agents (false), rather than shown as "coming soon".
        $link = fn (string $route, bool $adminOnly = false) => $adminOnly && ! $admin ? false : route($route);

        $groups = [
            ['title' => 'General', 'icon' => 'general', 'items' => [
                ['label' => 'Personal Settings', 'url' => $link('account.show')],
                ['label' => 'Users', 'url' => $link('admin.users.index', true)],
                ['label' => 'Tenants', 'url' => $admin && ! $tenantContext ? route('admin.tenants.index') : false],
                ['label' => 'Company Settings', 'url' => null],
            ]],
            ['title' => 'Security Control', 'icon' => 'security', 'items' => [
                ['label' => 'Profiles', 'url' => null],
                ['label' => 'Roles and Sharing', 'url' => null],
                ['label' => 'Compliance Settings', 'url' => null],
                ['label' => 'Support Access', 'url' => null],
                ['label' => 'Audit Log', 'url' => null],
            ]],
            ['title' => 'Channels', 'icon' => 'channels', 'items' => [
                ['label' => 'Email', 'url' => null],
                ['label' => 'Notification SMS', 'url' => null],
                ['label' => 'WhatsApp', 'url' => null],
                ['label' => 'Webforms', 'url' => null],
                ['label' => 'Chat', 'url' => null],
            ]],
            ['title' => 'Customization', 'icon' => 'custom', 'items' => [
                ['label' => 'Modules and Fields', 'url' => $supportEnabled ? $link('admin.modules.index', true) : false],
                ['label' => 'Wizards', 'url' => null],
                ['label' => 'Customize Home page', 'url' => null],
                ['label' => 'Templates', 'url' => $supportEnabled ? $link('templates.index') : false],
            ]],
            ['title' => 'Automation', 'icon' => 'automation', 'items' => [
                ['label' => 'Workflow Rules', 'url' => null],
                ['label' => 'Assignment Rules', 'url' => null],
                ['label' => 'Actions', 'url' => null],
            ]],
            ['title' => 'Data Administration', 'icon' => 'data', 'items' => [
                ['label' => 'Import', 'url' => $tenantContext && $admin ? $link('setup.import.index') : false],
                ['label' => 'Export', 'url' => null],
                ['label' => 'Data Backup', 'url' => $admin && ! $tenantContext ? route('db-backup.index') : false],
                ['label' => 'Remove sample data', 'url' => null],
                ['label' => 'Storage', 'url' => null],
                ['label' => 'Recycle Bin', 'url' => null],
            ]],
            ['title' => 'Reports', 'icon' => 'reports', 'items' => [
                ['label' => 'Team progress', 'url' => $supportEnabled ? $link('admin.progress', true) : false],
                ['label' => 'Ticket reports', 'url' => null],
                ['label' => 'Scheduled reports', 'url' => null],
            ]],
            ['title' => 'Marketplace', 'icon' => 'market', 'items' => [
                ['label' => 'Apps', 'url' => null],
                ['label' => 'Integrations', 'url' => null],
            ]],
            ['title' => 'Developer Hub', 'icon' => 'developer', 'items' => [
                ['label' => 'MCP for AI Agents', 'url' => null, 'new' => true],
                ['label' => 'APIs and SDKs', 'url' => null],
                ['label' => 'Webhooks', 'url' => null],
            ]],
        ];

        if ($tenantContext) {
            $tenantItems = [
                'General' => ['Personal Settings', 'Users', 'Company Settings'],
                'Data Administration' => $admin ? ['Import'] : [],
            ];

            if ($supportEnabled) {
                $tenantItems['Customization'] = ['Modules and Fields', 'Templates'];
                $tenantItems['Reports'] = ['Team progress'];
            }

            $groups = array_values(array_filter(array_map(function (array $group) use ($tenantItems) {
                if (! array_key_exists($group['title'], $tenantItems)) {
                    return null;
                }

                $group['items'] = array_values(array_filter($group['items'], fn ($item) => in_array($item['label'], $tenantItems[$group['title']], true)
                    && $item['url'] !== false));

                return $group['items'] === [] ? null : $group;
            }, $groups)));
        }

        return DeskPage::render('setup.index', ['groups' => array_map(function (array $g) {
            $g['items'] = array_values(array_filter($g['items'], fn ($it) => $it['url'] !== false));

            return $g;
        }, $groups)]);
    }
}
