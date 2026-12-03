/*
 * Recently visited pages (resources/views/partials/recent.blade.php). Every page view, full or in place (partial.js),
 * is remembered in sessionStorage for the signed-in user, with its module; hovering the cRc logo shows the list of the
 * module being used (tabs switch to the other one).
 */
(function () {
    var panel = document.getElementById('recent-panel');
    var logo = document.querySelector('header a.brand');
    if (!panel || !logo || !panel.showPopover) { return; }   // old browser: no list, the logo is just the link

    var MAX = 50;   // one row that scrolls sideways, so a longer history takes no more room
    var key = 'crc-recent-' + panel.getAttribute('data-user');

    function read() {
        try {
            var items = JSON.parse(sessionStorage.getItem(key) || '[]');
            return Array.isArray(items) ? items : [];
        } catch (e) { return []; }
    }

    function write(items) {
        try { sessionStorage.setItem(key, JSON.stringify(items)); } catch (e) { /* storage blocked: no history */ }
    }

    function currentUrl() {
        var params = new URLSearchParams(location.search);
        params.delete('new');   // "?new=1" only opens a pop-up
        var query = params.toString();
        return location.pathname + (query ? '?' + query : '');
    }

    // "28 Nov, 2:05 pm" in the browser's own clock (the year only when it is not this one).
    function when(at) {
        if (typeof at !== 'number') { return ''; }
        var date = new Date(at);
        var options = { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', hour12: true };
        if (date.getFullYear() !== new Date().getFullYear()) { options.year = 'numeric'; }
        return date.toLocaleString('en-IN', options);
    }

    // The module being used (Support Desk or CRM Desk): the #module-theme marker, which partial.js keeps current.
    var NAMES = { support: 'Support Desk', crm: 'CRM Desk' };
    function moduleNow() {
        var m = document.getElementById('module-theme');
        var name = m ? m.textContent.trim() : '';
        return NAMES[name] ? name : 'support';
    }
    var shown = null;   // the tab chosen in the open panel (null = the current module)

    function remember() {
        var title = document.title.replace(/\s*-\s*cRc$/, '').trim();
        if (!title) { return; }
        var status = new URLSearchParams(location.search).get('status');
        if (status) { title += ' (' + status.replace(/_/g, ' ') + ')'; }
        var url = currentUrl();
        var items = read().filter(function (item) { return item.url !== url; });
        items.unshift({ url: url, title: title, at: Date.now(), module: moduleNow() });   // revisiting moves it up with the new time
        write(items.slice(0, MAX + 1));   // one extra: the page being shown is left out of the list
    }

    function render() {
        var list = panel.querySelector('[data-recent-list]');
        var here = currentUrl();
        var mod = shown || moduleNow();
        var items = read().filter(function (item) {
            // Only paths on this site ("/x", never "//host" or "javascript:"), and only the module asked for
            // (visits stored before modules existed count as Support Desk).
            return typeof item.url === 'string' && /^\/(?!\/)/.test(item.url) && item.url !== here
                && (item.module || 'support') === mod;
        }).slice(0, MAX);
        panel.querySelectorAll('[data-recent-tab]').forEach(function (b) {
            var on = b.getAttribute('data-recent-tab') === mod;
            b.classList.toggle('on', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        panel.querySelectorAll('[data-recent-home]').forEach(function (a) { a.hidden = a.getAttribute('data-recent-home') !== mod; });
        panel.querySelector('[data-recent-empty]').textContent = 'No other ' + NAMES[mod] + ' pages visited yet.';

        list.textContent = '';
        items.forEach(function (item) {
            var a = document.createElement('a');
            a.className = 'recent-item';
            a.href = item.url;
            var name = document.createElement('span');
            name.textContent = item.title;
            a.appendChild(name);
            var stamp = when(item.at);
            if (stamp) {
                var time = document.createElement('small');
                time.textContent = stamp;
                a.appendChild(time);
            }
            a.title = item.title + (stamp ? ' - ' + stamp : '');
            list.appendChild(a);
        });
        panel.querySelector('[data-recent-empty]').hidden = items.length > 0;
    }

    // Hovering the logo opens the panel; it stays while the pointer is on the logo or the panel. A click on the logo
    // is still the ordinary link to the dashboard. The short delays stop it flashing and let the pointer travel across.
    var openTimer = null;
    var closeTimer = null;

    function open() {
        clearTimeout(closeTimer);
        if (panel.matches(':popover-open')) { return; }
        shown = null;   // each time it opens, it starts on the module being used
        render();
        panel.showPopover();
    }

    function close() {
        clearTimeout(openTimer);
        if (panel.matches(':popover-open')) { panel.hidePopover(); }
    }

    function enter(e) {
        if (e.pointerType !== 'mouse') { return; }   // a touch tap just follows the link
        clearTimeout(closeTimer);
        openTimer = setTimeout(open, 120);
    }

    function leave(e) {
        if (e.pointerType !== 'mouse') { return; }
        clearTimeout(openTimer);
        closeTimer = setTimeout(close, 350);
    }

    [logo, panel].forEach(function (el) {
        el.addEventListener('pointerenter', enter);
        el.addEventListener('pointerleave', leave);
    });
    logo.addEventListener('click', close);
    panel.addEventListener('click', function (e) {   // the tabs: show the other module's history
        var tab = e.target.closest ? e.target.closest('[data-recent-tab]') : null;
        if (tab) { shown = tab.getAttribute('data-recent-tab'); render(); }
    });
    logo.addEventListener('keydown', function (e) {   // keyboard: arrow down opens it, Escape closes (native)
        if (e.key === 'ArrowDown') { e.preventDefault(); open(); }
    });

    document.addEventListener('submit', function (e) {
        if (e.target.matches && e.target.matches('form.who')) {   // log out
            try { sessionStorage.removeItem(key); } catch (err) { /* nothing stored */ }
        }
    });

    document.addEventListener('partial:updated', remember);
    window.addEventListener('popstate', function () { setTimeout(remember, 300); });
    remember();
})();
