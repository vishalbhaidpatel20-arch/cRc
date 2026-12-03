{{--
  "Recent" panel: shown while the pointer is over the cRc logo in the header (public/js/recent.js). It lists the pages visited in this browser
  tab, newest first, and slides out like the sidebar panels. Nothing is sent to the server: the list lives in
  sessionStorage (per user, gone when the tab closes, cleared on log out), because page titles can name contacts and
  tickets. A click on the logo still goes to the dashboard.
  Per module (user's request): each visit is stored with its module (Support Desk or CRM Desk) and the panel shows the
  module being used; the two tabs switch to the other module's history.
--}}
<div id="recent-panel" class="side-panel" popover data-user="{{ auth()->user()->user_id }}">
    <div class="side-panel-head">
        <strong>Recent</strong>
        <span class="recent-tabs" role="group" aria-label="History of">
            <button type="button" data-recent-tab="support">Support Desk</button>
            <button type="button" data-recent-tab="crm">CRM Desk</button>
        </span>
    </div>
    <div class="recent-row">
        <a class="recent-item recent-home" href="{{ route(auth()->user()->homeRoute()) }}" data-recent-home="support">Dashboard</a>
        <a class="recent-item recent-home recent-home-crm" href="{{ route('crm.dashboard') }}" data-recent-home="crm" hidden>CRM dashboard</a>
        <div class="recent-list" data-recent-list></div>
        <span class="muted" data-recent-empty>No other pages visited yet.</span>
    </div>
</div>
