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

    // A module's child items are OPEN by default (user's request; the server renders them open). A DOUBLE click on the
    // module closes them, another double click opens them again; each module on its own, remembered for this tab
    // (the rail is redrawn after every navigation). A single click goes to the module's dashboard.
    var FLY = 'crc-fly-closed';
    function closedList() {
        try { var v = JSON.parse(sessionStorage.getItem(FLY) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; }
    }
    function saveClosed(list) {
        try { sessionStorage.setItem(FLY, JSON.stringify(list)); } catch (e) { /* storage blocked */ }
    }
    // Narrow screens: the module items open inside the drawer (nothing floats over the page), so this now closes the
    // drawer itself rather than the items.
    function closeFly() { setDrawer(false); }

    // Phones and tablets: the sidebar is a drawer from the left, opened by the .side-open button beside the logo
    // (user's request: no module row on top of the page). Closed by the button, the shaded page, Escape, a followed
    // link, or growing past 860px.
    function setDrawer(open) {
        document.documentElement.classList.toggle('side-drawer-open', open && narrow());
        var btn = document.querySelector('.side-open');
        if (btn) { btn.setAttribute('aria-expanded', open && narrow() ? 'true' : 'false'); }
    }
    document.addEventListener('click', function (e) {
        if (!e.target.closest) { return; }
        if (e.target.closest('.side-open')) {
            setDrawer(!document.documentElement.classList.contains('side-drawer-open'));
            return;
        }
        if (e.target.closest('[data-side-close]') || e.target.closest('#side-menu .side-fly a')) { setDrawer(false); }
    });
    window.matchMedia('(max-width: 860px)').addEventListener('change', function () { setDrawer(false); });
    // Swipe in from the left edge opens the drawer; a swipe to the left closes it.
    var swipe = null;
    document.addEventListener('touchstart', function (e) {
        if (!narrow() || e.touches.length !== 1) { swipe = null; return; }
        var t = e.touches[0];
        var isOpen = document.documentElement.classList.contains('side-drawer-open');
        swipe = (isOpen || t.clientX < 24) ? { x: t.clientX, y: t.clientY, open: isOpen } : null;
    }, { passive: true });
    document.addEventListener('touchend', function (e) {
        if (!swipe || !e.changedTouches.length) { return; }
        var t = e.changedTouches[0], dx = t.clientX - swipe.x, dy = Math.abs(t.clientY - swipe.y);
        if (dy < 60) {
            if (!swipe.open && dx > 60) { setDrawer(true); }
            if (swipe.open && dx < -60) { setDrawer(false); }
        }
        swipe = null;
    }, { passive: true });
    function setOpen(item, open) {
        item.classList.toggle('open', open);
        var b = item.querySelector('[data-fly]');
        if (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    // Module search (the box above the modules): hides the modules and items that do not match. A module whose own name
    // matches keeps all its items. Delegated, because partial.js redraws the sidebar after every navigation.
    function sideFind(input) {
        var menu = input.closest('#side-menu');
        var q = input.value.trim().toLowerCase();
        var any = false;
        menu.classList.toggle('side-searching', q !== '');
        menu.querySelectorAll('.side-item[data-item]').forEach(function (item) {
            var entry = item.querySelector('.side-entry');
            var own = !q || (entry.textContent + ' ' + (entry.getAttribute('title') || '')).toLowerCase().indexOf(q) >= 0;
            var hits = 0;
            item.querySelectorAll('.side-fly > a, .side-fly > .side-link').forEach(function (row) {
                var text = (row.textContent + ' ' + (row.getAttribute('title') || '') + ' ' + (row.getAttribute('aria-label') || '')).toLowerCase();
                var show = own || text.indexOf(q) >= 0;
                row.classList.toggle('side-miss', !show);
                if (show) { hits++; }
            });
            var visible = own || hits > 0;
            item.classList.toggle('side-miss', !visible);
            if (visible) { any = true; }
        });
        var none = menu.querySelector('[data-side-none]');
        if (none) { none.hidden = any; }
    }
    document.addEventListener('input', function (e) {
        if (e.target.matches && e.target.matches('[data-side-find]')) { sideFind(e.target); }
    });
    // after an in-place page change the sidebar is redrawn: keep the list in step with whatever the box still holds
    document.addEventListener('partial:updated', function () {
        var box = document.querySelector('[data-side-find]');
        if (box) { sideFind(box); }
    });
    document.addEventListener('keydown', function (e) {
        if (!e.target.matches || !e.target.matches('[data-side-find]')) { return; }
        if (e.key === 'Escape') { e.stopImmediatePropagation(); e.target.value = ''; sideFind(e.target); return; }
        if (e.key === 'Enter') {
            e.preventDefault();
            // the first matching page link shown ("coming soon" rows have no link), else the first matching module
            var menu = e.target.closest('#side-menu');
            var visible = function (a) { return a.offsetParent !== null; };
            var first = Array.prototype.find.call(menu.querySelectorAll('.side-item:not(.side-miss) .side-fly > a:not(.side-miss)'), visible)
                || Array.prototype.find.call(menu.querySelectorAll('.side-item:not(.side-miss) > .side-entry'), visible);
            if (!first) { return; }
            e.target.value = '';
            sideFind(e.target);
            setDrawer(false);
            if (first.hasAttribute('data-fly')) { passing = first; }   // a module link: skip the double-click wait
            first.click();
        }
    });

    // The module logo is a link to its dashboard. Its click is held back a moment (captured before partial.js follows the
    // link): a second click within DOUBLE ms makes it a double click, which only closes or opens the items; otherwise
    // the link is followed as usual.
    var DOUBLE = 280, waiting = null, passing = null;
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-fly]') : null;
        if (!a) { return; }
        if (passing === a) { passing = null; return; }   // the held-back single click, now followed
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) { return; }   // new tab or window: leave it to the browser
        e.preventDefault();
        e.stopPropagation();
        var item = a.closest('.side-item');
        var id = item.getAttribute('data-item');
        if (waiting && waiting.id === id) {
            clearTimeout(waiting.timer);
            waiting = null;
            var open = !item.classList.contains('open');
            setOpen(item, open);
            var list = closedList().filter(function (x) { return x !== id; });
            if (!open) { list.push(id); }
            saveClosed(list);
            return;
        }
        if (waiting) { clearTimeout(waiting.timer); }
        waiting = { id: id, timer: setTimeout(function () {
            waiting = null;
            if (!a.isConnected) { return; }
            // A single click on a CLOSED module opens its items again AND goes to its dashboard (user's request).
            if (!item.classList.contains('open')) {
                setOpen(item, true);
                saveClosed(closedList().filter(function (x) { return x !== id; }));
            }
            setDrawer(false);
            passing = a;
            a.click();
        }, DOUBLE) };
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
        if (!menu) { return; }
        var closed = closedList();
        menu.querySelectorAll('.side-item[data-item]').forEach(function (item) {
            setOpen(item, closed.indexOf(item.getAttribute('data-item')) < 0);
        });
    }


    // Folded rail, hovered: .side-hot widens it (the page moves aside), .side-wide gives it the open layout (rows with names).
    // On leaving, the width shrinks first and the rows keep their open layout until it has, so nothing snaps to the icon layout
    // while the rail is still wide (that was the glitch when closing).
    (function () {
        var menu = document.getElementById('side-menu');
        if (!menu) { return; }
        var timer = null;
        function hot() {
            clearTimeout(timer);
            menu.classList.add('side-hot', 'side-wide');
        }
        function cool() {
            menu.classList.remove('side-hot');
            clearTimeout(timer);
            timer = setTimeout(function () { if (!menu.classList.contains('side-hot')) { menu.classList.remove('side-wide'); } }, 300);
        }
        // NOT from the fold button on the corner: it sticks out past the rail's edge and moves with it, so widening the
        // rail from there slid the button away from the pointer, the rail folded back, the button came back... (the
        // flicker the user recorded). Moving on into the rail itself widens it as usual.
        menu.addEventListener('pointerover', function (e) {
            if (e.pointerType === 'touch') { return; }
            if (e.target.closest && e.target.closest('.side-fold') && !menu.classList.contains('side-hot')) { return; }
            hot();
        });
        menu.addEventListener('pointerleave', function (e) { if (e.pointerType !== 'touch' && !menu.matches(':focus-within:has(:focus-visible)')) { cool(); } });
        menu.addEventListener('focusin', function (e) { if (e.target.matches && e.target.matches(':focus-visible')) { hot(); } });
        menu.addEventListener('focusout', function (e) { if (!menu.contains(e.relatedTarget) && !menu.matches(':hover')) { cool(); } });
    })();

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
