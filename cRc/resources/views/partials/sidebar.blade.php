{{--
  Left icon rail, always visible on signed-in pages, beside the content (not in the header), centred under the header logo.
  One "Modules" section (no button, listed straight away): Tickets first (its statuses open in a card beside it), then the
  modules that have components (today CRM, with its cRm badge, partials/crm-logo).
  Clicking an entry opens its components in a small card BESIDE it (CRM: Leads, Contacts...).
  data-sync: partial.js redraws the rail after an in-place navigation; public/js/sidebar.js re-opens what was open and
  marks the active tile. $sideModules comes from AppServiceProvider.
--}}
@php
    $ticketIcon = '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>';
    $isAdminUser = auth()->user()->isAdmin();
    $isTenantContext = tenancy()->initialized;
    $tenantPlan = $isTenantContext ? (tenant('plan') ?: 'complete') : 'complete';
    $showSupportModule = ! $isTenantContext || in_array($tenantPlan, ['support', 'complete'], true);
    $showCrmModule = ! $isTenantContext || in_array($tenantPlan, ['crm', 'complete'], true);
    // Components a module opens beside it: first word match on the module name wins. "url" is null while a component has
    // no page yet (it shows as a faded "coming soon" tile). CRM is a separate module with its own accounts and contacts
    // (user's request): every component has its own page, and none links to the support desk's pages.
    $sideComponentSets = [
        '\bcrm\b' => [
            ['label' => 'Leads', 'url' => route('crm.leads.index'), 'on' => request()->routeIs('crm.leads.*'), 'c' => '#d9480f', 'bg' => '#ffe8d9', 'icon' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>'],
            ['label' => 'Contacts', 'url' => route('crm.contacts.index'), 'on' => request()->routeIs('crm.contacts.*'), 'c' => '#1d6fc4', 'bg' => '#e1efff', 'icon' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>'],
            ['label' => 'Accounts', 'url' => route('crm.accounts.index'), 'on' => request()->routeIs('crm.accounts.*'), 'c' => '#5B4BDB', 'bg' => '#ece9ff', 'icon' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>'],
            ['label' => 'Deals', 'url' => route('crm.deals.index'), 'on' => request()->routeIs('crm.deals.*'), 'c' => '#0b7a4b', 'bg' => '#e1f5ea', 'icon' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
            ['label' => 'Tasks', 'url' => route('crm.tasks.index'), 'on' => request()->routeIs('crm.tasks.*'), 'c' => '#b26b00', 'bg' => '#fff1d6', 'icon' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m8.5 12 2.5 2.5 4.5-5"/>'],
            ['label' => 'Meetings', 'url' => route('crm.meetings.index'), 'on' => request()->routeIs('crm.meetings.*'), 'c' => '#0b7285', 'bg' => '#dff4f7', 'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>'],
            ['label' => 'Calls', 'url' => route('crm.calls.index'), 'on' => request()->routeIs('crm.calls.*'), 'c' => '#2f9e44', 'bg' => '#e3f6e7', 'icon' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'],
            ['label' => 'Campaigns', 'url' => route('crm.campaigns.index'), 'on' => request()->routeIs('crm.campaigns.*'), 'c' => '#c2255c', 'bg' => '#fde4ee', 'icon' => '<path d="M3 11v3l14 5V6z"/><path d="M17 9a4 4 0 0 1 0 6"/><path d="M6 15v4"/>'],
        ],
    ];
    if ($isAdminUser && $isTenantContext && $tenantPlan === 'crm') {
        array_unshift($sideComponentSets['\bcrm\b'], [
            'label' => 'Users',
            'url' => route('admin.users.index'),
            'on' => request()->routeIs('admin.users.*', 'admin.profile-requests.*'),
            'c' => '#c2255c',
            'bg' => '#fde4ee',
            'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        ]);
    }
    $sideParts = function (string $name) use ($sideComponentSets) {
        foreach ($sideComponentSets as $pattern => $set) {
            if (preg_match('/'.$pattern.'/i', $name)) { return $set; }
        }
        return [];
    };
    $supportPages = array_values(array_filter([
        ['label' => 'Tickets', 'url' => route('tickets.index'), 'on' => request()->routeIs('tickets.*'), 'c' => '#2f80ed', 'bg' => '#e1efff', 'icon' => $ticketIcon],
        ['label' => 'Companies', 'url' => route('companies.index'), 'on' => request()->routeIs('companies.*'), 'c' => '#5B4BDB', 'bg' => '#ece9ff',
         'icon' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>'],
        ['label' => 'Contacts', 'url' => route('contacts.index'), 'on' => request()->routeIs('contacts.*'), 'c' => '#1d6fc4', 'bg' => '#e1efff',
         'icon' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>'],
        $isAdminUser ? ['label' => 'Users', 'url' => route('admin.users.index'), 'on' => request()->routeIs('admin.users.*', 'admin.profile-requests.*'), 'c' => '#c2255c', 'bg' => '#fde4ee',
         'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>'] : null,
        $isAdminUser ? ['label' => 'Team progress', 'url' => route('admin.progress'), 'on' => request()->routeIs('admin.progress'), 'c' => '#0b7a4b', 'bg' => '#e1f5ea',
         'icon' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/><path d="M16 8h3v3"/>'] : null,
    ]));
    // The Support module starts open on its own pages (ticket lists, companies, contacts, users, team progress).
    $supportActive = request()->routeIs('tickets.*', 'admin.dashboard', 'agent.dashboard') || collect($supportPages)->contains('on', true);
    $crmActive = request()->routeIs('crm.*');
@endphp
<aside id="side-menu" class="side-menu" aria-label="Modules" data-sync>
    <div class="side-top">
        {{-- Module search (user's request, in the space above the modules): filters the modules and their items as you
             type; Enter opens the first match, Escape clears. Browser only (public/js/sidebar.js), nothing is sent. --}}
        <label class="side-find" title="Search modules and their pages">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" placeholder="Search modules" aria-label="Search modules" autocomplete="off" data-side-find>
        </label>
        {{-- Fold to logos only / open again (wide screens; remembered in this browser by public/js/sidebar.js). --}}
        <button type="button" class="side-fold" data-side-fold aria-label="Show logos only" title="Show logos only">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
        </button>
    </div>
    {{--
      Two main modules (user's request): "Support" (the support desk: ticket statuses, Companies, Contacts, and for admins Users
      and Team progress; these moved here from the navbar) and "CRM" (its own components, none built yet). A module's
      child items show under it on hover and stay open after a click (public/js/sidebar.js); the module of the page being
      shown starts open.
    --}}
    <div class="side-section side-modules-sec">
        <div class="side-sec-title">Modules</div>
        <div class="side-list">
            @if($showSupportModule)
            <div class="side-item open" data-item="support">
                <a href="{{ route(auth()->user()->homeRoute()) }}" @class(['side-entry', 'on' => $supportActive]) data-fly="support" aria-expanded="true" title="Support Desk dashboard" @if(request()->routeIs('admin.dashboard', 'agent.dashboard')) aria-current="page" @endif>
                    {{-- Animated headset (user's request, like the cRm badge): a "listening" tilt every few seconds with sound
                         waves, a bob and a glowing ring on hover. CSS: .sup-logo in layouts/app. --}}
                    <span class="module-logo sup-logo" style="background:linear-gradient(135deg,#5B4BDB,#2f80ed)">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <g class="sup-head"><path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2z"/><path d="M3 15a2 2 0 0 0 2 2h1v-6H5a2 2 0 0 0-2 2z"/><path class="sup-mic" d="M18 17v1a3 3 0 0 1-3 3h-3"/></g>
                            <circle class="sup-dot" cx="12" cy="21" r="1.3" fill="#FFB84D" stroke="none"/>
                        </svg>
                        <i class="sup-wave sup-wave-1" aria-hidden="true"></i><i class="sup-wave sup-wave-2" aria-hidden="true"></i>
                    </span>
                    <span class="side-label">Support Desk</span>
                </a>
                <div class="side-fly" data-fly-for="support">
                    {{-- Phones: a tap on the module opens this card, so the dashboard link is repeated here. --}}
                    <a class="side-row side-dash" href="{{ route(auth()->user()->homeRoute()) }}" title="Support dashboard"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg></span><span class="side-label">Dashboard</span></a>
                    <div class="side-fly-head">Pages</div>
                    @foreach($supportPages as $pg)
                        <a @class(['side-row', 'active' => $pg['on']]) @if($pg['on']) aria-current="true" @endif href="{{ $pg['url'] }}" title="{{ $pg['label'] }}" style="--c:{{ $pg['c'] }};--bg:{{ $pg['bg'] }}"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $pg['icon'] !!}</svg></span><span class="side-label">{{ $pg['label'] }}</span></a>
                    @endforeach
                </div>
            </div>
            @endif
            @if($showCrmModule)
            <div class="side-item open" data-item="crm">
                <a href="{{ route('crm.dashboard') }}" @class(['side-entry', 'on' => $crmActive]) data-fly="crm" aria-expanded="true" title="CRM Desk dashboard" @if($crmActive) aria-current="page" @endif>
                    @include('partials.crm-logo')
                    <span class="side-label">CRM Desk</span>
                </a>
                <div class="side-fly" data-fly-for="crm">
                    <a class="side-row side-dash" href="{{ route('crm.dashboard') }}" title="CRM dashboard"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg></span><span class="side-label">Dashboard</span></a>
                    <div class="side-fly-head">Pages</div>
                    @foreach($sideComponentSets['\bcrm\b'] as $p)
                        @if($p['url'])
                            <a @class(['side-link', 'active' => $p['on'] ?? false]) href="{{ $p['url'] }}" style="--c:{{ $p['c'] }};--bg:{{ $p['bg'] }}" title="{{ $p['label'] }}" @if($p['on'] ?? false) aria-current="page" @endif>
                                <span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $p['icon'] !!}</svg></span>
                                <span class="side-label">{{ $p['label'] }}</span>
                            </a>
                        @else
                        <span class="side-link side-soon" style="--c:{{ $p['c'] }};--bg:{{ $p['bg'] }}" title="{{ $p['label'] }} is coming soon">
                            <span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $p['icon'] !!}</svg></span>
                            <span class="side-label">{{ $p['label'] }}</span>
                        </span>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
    <p class="side-none" data-side-none hidden>No modules found</p>
</aside>
