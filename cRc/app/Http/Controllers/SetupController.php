<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Setup (GET /setup, the gear icon in the header, everyone signed in): the app's settings in cards by area (user's
 * request, from a screenshot). Most items are placeholders for now ("coming soon", no link); the ones that already exist
 * link to their pages; admin-only pages are listed for admins only (the routes check the role anyway).
 */
class SetupController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admin = $request->user()->isAdmin();
        // An admin-only page is left out for agents (false), rather than shown as "coming soon".
        $link = fn (string $route, bool $adminOnly = false) => $adminOnly && ! $admin ? false : route($route);

        $groups = [
            ['title' => 'General', 'icon' => 'general', 'items' => [
                ['label' => 'Personal Settings', 'url' => $link('account.show')],
                ['label' => 'Users', 'url' => $link('admin.users.index', true)],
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
                ['label' => 'Modules and Fields', 'url' => $link('admin.modules.index', true)],
                ['label' => 'Wizards', 'url' => null],
                ['label' => 'Customize Home page', 'url' => null],
                ['label' => 'Templates', 'url' => $link('templates.index')],
            ]],
            ['title' => 'Automation', 'icon' => 'automation', 'items' => [
                ['label' => 'Workflow Rules', 'url' => null],
                ['label' => 'Assignment Rules', 'url' => null],
                ['label' => 'Actions', 'url' => null],
            ]],
            ['title' => 'Data Administration', 'icon' => 'data', 'items' => [
                ['label' => 'Import', 'url' => null],
                ['label' => 'Export', 'url' => null],
                ['label' => 'Data Backup', 'url' => $link('db-backup.index', true)],
                ['label' => 'Remove sample data', 'url' => null],
                ['label' => 'Storage', 'url' => null],
                ['label' => 'Recycle Bin', 'url' => null],
            ]],
            ['title' => 'Reports', 'icon' => 'reports', 'items' => [
                ['label' => 'Team progress', 'url' => $link('admin.progress', true)],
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

        return view('setup.index', ['groups' => array_map(function (array $g) {
            $g['items'] = array_values(array_filter($g['items'], fn ($it) => $it['url'] !== false));

            return $g;
        }, $groups)]);
    }
}
