/*
 * Left sidebar (resources/views/partials/sidebar.blade.php). It sits outside <main>, so it survives in-place
 * navigation (partial.js); this marks the link of the ticket list being shown, after every navigation, and
 * closes the narrow-screen header menu once a link in it is followed.
 * "Modules" is a <details> group that stays open until clicked again (remembered for this tab).
 * A module's child items show under it on hover; a click on the module OR on one of its child items pins them open until
 * the module itself is clicked again.
 */
(function () {
    function markActive() {
        var menu = document.getElementById('side-menu');
        if (!menu) { return; }
        var onTickets = /^\/tickets\/?$/.test(location.pathname);
        var status = new URLSearchParams(location.search).get('status') || 'open';   // the list's default filter
        var toggle = menu.querySelector('[data-side-toggle="tickets"]');
        if (toggle) { toggle.classList.toggle('active', onTickets); }
        menu.querySelectorAll('[data-side-status]').forEach(function (a) {
            var active = onTickets && a.getAttribute('data-side-status') === status;
            a.classList.toggle('active', active);
            if (active) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); }
        });
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('.nav-links a') : null;
        var panel = link && link.closest('[popover]');   // the header menu is only a popover on narrow screens
        if (panel && panel.matches(':popover-open')) { panel.hidePopover(); }
    });

    function narrow() { return window.matchMedia('(max-width: 860px)').matches; }

    // The two groups (Modules, Tickets): open until their button is clicked again. In the narrow layout they float over
    // the page, so there they close after a choice or a tap elsewhere.
    var GROUPS = { 'side-modules': 'crc-modules-open' };
    function restoreGroups() {
        Object.keys(GROUPS).forEach(function (id) {
            var group = document.getElementById(id);
            try { if (group && !narrow() && sessionStorage.getItem(GROUPS[id]) === '1') { group.open = true; } } catch (e) { /* storage blocked */ }
        });
    }
    document.addEventListener('toggle', function (e) {
        var key = GROUPS[e.target.id];
        if (!key || !e.target.isConnected) { return; }
        if (!e.target.open) { closeFly(); }
        if (narrow()) { return; }
        try { if (e.target.open) { sessionStorage.setItem(key, '1'); } else { sessionStorage.removeItem(key); } } catch (err) { /* storage blocked */ }
    }, true);
    document.addEventListener('click', function (e) {
        if (!narrow()) { return; }
        Object.keys(GROUPS).forEach(function (id) {
            var group = document.getElementById(id);
            if (group && group.open && (!group.contains(e.target) || e.target.closest('a'))) { group.open = false; }
        });
    });

    // A module's child items show under it while the pointer is on it (CSS). A click PINS them open until the module is
    // clicked again; each module on its own, remembered for this tab (the rail is redrawn after every navigation).
    var FLY = 'crc-fly-open';
    function pinned() {
        try { var v = JSON.parse(sessionStorage.getItem(FLY) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; }
    }
    function savePinned(list) {
        try { sessionStorage.setItem(FLY, JSON.stringify(list)); } catch (e) { /* storage blocked */ }
    }
    function closeFly() {   // narrow screens only: the pinned card floats over the page
        if (!narrow()) { return; }
        document.querySelectorAll('#side-menu .side-item.open').forEach(function (i) { setOpen(i, false); });
    }
    function setOpen(item, open) {
        item.classList.toggle('open', open);
        var b = item.querySelector('[data-fly]');
        if (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-fly]') : null;
        if (btn) {
            var item = btn.closest('.side-item');
            var id = item.getAttribute('data-item');
            var open = !item.classList.contains('open');
            setOpen(item, open);
            if (!narrow()) {
                var list = pinned().filter(function (x) { return x !== id; });
                if (open) { list.push(id); }
                savePinned(list);
            }
            return;
        }
        // A click on a child item also pins its module open (it stays open on the page the link goes to).
        var child = e.target.closest ? e.target.closest('.side-fly .side-link') : null;
        if (child && !narrow()) {
            var parent = child.closest('.side-item');
            var pid = parent.getAttribute('data-item');
            setOpen(parent, true);
            var keep = pinned().filter(function (x) { return x !== pid; });
            keep.push(pid);
            savePinned(keep);
            return;
        }
        if (narrow() && (!e.target.closest || !e.target.closest('.side-fly') || e.target.closest('.side-fly a'))) { closeFly(); }
    });
    // The module logo is a link to its dashboard. On phones the first tap only opens its card (captured before partial.js
    // follows the link); the card repeats the dashboard link. On wide screens the click goes to the dashboard.
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-fly]') : null;
        if (a && narrow() && !a.closest('.side-item').classList.contains('open')) { e.preventDefault(); }
    }, true);
    // The mouse wheel over the sidebar scrolls only the sidebar, never the page (user's request); the page scrolls on its
    // own. Wide screens only: under 860px the sidebar is a row on top of the page.
    document.addEventListener('wheel', function (e) {
        var menu = e.target.closest ? e.target.closest('#side-menu') : null;
        if (!menu || narrow() || e.ctrlKey) { return; }
        e.preventDefault();
        var step = e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? menu.clientHeight : 1);
        menu.scrollTop += e.deltaY * step;
    }, { passive: false });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeFly(); } });
    // The footer is full width under the sidebar. Instead of letting it push the sticky sidebar up, the sidebar ENDS where
    // the footer starts: its top stays put and it only gets shorter (scrolling inside itself), never moves (user's request).
    var fitQueued = false;
    function fitSide() {
        fitQueued = false;
        var menu = document.getElementById('side-menu');
        if (!menu) { return; }
        if (narrow()) { menu.style.maxHeight = ''; return; }
        var head = document.querySelector('header');
        var top = head ? head.getBoundingClientRect().bottom : 65;
        var room = window.innerHeight - top;
        var foot = document.querySelector('footer.site');
        if (foot && foot.offsetParent !== null) { room = Math.min(room, foot.getBoundingClientRect().top - top); }
        menu.style.maxHeight = Math.max(room, 120) + 'px';
    }
    function queueFit() { if (!fitQueued) { fitQueued = true; requestAnimationFrame(fitSide); } }
    window.addEventListener('scroll', queueFit, { passive: true });
    window.addEventListener('resize', queueFit);
    window.addEventListener('load', queueFit);
    document.addEventListener('partial:updated', queueFit);
    queueFit();
    function restoreFly() {
        var menu = document.getElementById('side-menu');
        if (!menu || narrow()) { return; }
        pinned().forEach(function (id) {
            var item = menu.querySelector('.side-item[data-item="' + id + '"]');
            if (item) { setOpen(item, true); }
        });
    }

    // Fold button: open sidebar (names) <-> logos only. Kept in this browser (localStorage), read again in the <head>.
    var FOLD = 'crc-side-collapsed';
    function syncFold() {
        var b = document.querySelector('[data-side-fold]');
        if (!b) { return; }
        var folded = document.documentElement.classList.contains('side-collapsed');
        var text = folded ? 'Show names' : 'Show logos only';
        b.setAttribute('aria-label', text);
        b.title = text;
        b.setAttribute('aria-expanded', folded ? 'false' : 'true');
    }
    document.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('[data-side-fold]')) { return; }
        var folded = document.documentElement.classList.toggle('side-collapsed');
        try { if (folded) { localStorage.setItem(FOLD, '1'); } else { localStorage.removeItem(FOLD); } } catch (err) { /* storage blocked */ }
        // Just folded with the pointer still on it: stay small until the pointer leaves (hovering would open it again at once).
        var menu = document.getElementById('side-menu');
        if (menu && folded) {
            menu.classList.add('just-folded');
            e.target.closest('[data-side-fold]').blur();
            menu.addEventListener('mouseleave', function () { menu.classList.remove('just-folded'); }, { once: true });
        }
        syncFold();
    });
    document.addEventListener('partial:updated', syncFold);
    syncFold();

    document.addEventListener('partial:updated', function () { restoreGroups(); restoreFly(); });
    window.addEventListener('popstate', function () { setTimeout(function () { restoreGroups(); restoreFly(); }, 300); });
    document.addEventListener('partial:updated', markActive);
    // Module colours (CRM Desk pink, Support Desk blue): follow the #module-theme marker after an in-place page change.
    function setTheme(name) {
        if (name === 'crm' || name === 'support') { document.documentElement.setAttribute('data-module', name); }
    }
    function syncTheme() {
        var m = document.getElementById('module-theme');
        if (m) { setTheme(m.textContent.trim()); }
    }
    document.addEventListener('partial:updated', syncTheme);
    // Instant switch (user's request): a click on a module or any of its items changes the colours before the page loads.
    document.addEventListener('click', function (e) {
        if (!e.target.closest || e.defaultPrevented) { return; }
        var link = e.target.closest('a[href]');
        if (!link) { return; }
        var item = link.closest('#side-menu .side-item');
        if (item) { setTheme(item.getAttribute('data-item') === 'crm' ? 'crm' : 'support'); return; }
        if (link.closest('header a.brand')) { setTheme('support'); }
    }, true);
    window.addEventListener('popstate', function () { setTimeout(syncTheme, 300); });
    window.addEventListener('popstate', function () { setTimeout(markActive, 0); });
    document.documentElement.classList.add('side-js');
    restoreGroups();
    restoreFly();
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { markActive(); restoreGroups(); restoreFly(); }); } else { markActive(); }
})();
