{{--
  "Recent" panel: shown while the pointer is over the cRc logo in the header (public/js/recent.js). It lists the pages visited in this browser
  tab, newest first, and slides out like the sidebar panels. Nothing is sent to the server: the list lives in
  sessionStorage (per user, gone when the tab closes, cleared on log out), because page titles can name contacts and
  tickets. A click on the logo still goes to the dashboard.
--}}
<div id="recent-panel" class="side-panel" popover data-user="{{ auth()->user()->user_id }}">
    <div class="side-panel-head"><strong>Recent</strong></div>
    <div class="recent-row">
        <a class="recent-item recent-home" href="{{ route(auth()->user()->homeRoute()) }}">Dashboard</a>
        <div class="recent-list" data-recent-list></div>
        <span class="muted" data-recent-empty>No other pages visited yet.</span>
    </div>
</div>
