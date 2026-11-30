/*
 * Left sidebar (resources/views/partials/sidebar.blade.php). It sits outside <main>, so it survives in-place
 * navigation (partial.js); this marks the link of the ticket list being shown, after every navigation, and
 * closes the narrow-screen header menu once a link in it is followed.
 * The Modules panel is different: it stays open until its button is clicked again.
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
    // The Modules panel stays open until the Modules button is clicked again (popover="manual"). A navigation can
    // redraw the rail, and a reload starts over, so the choice is remembered for this tab and the panel re-opened.
    var PINNED = 'crc-modules-open';
    function remember(open) {
        try { if (open) { sessionStorage.setItem(PINNED, '1'); } else { sessionStorage.removeItem(PINNED); } } catch (e) { /* storage blocked */ }
    }
    function restoreModules() {
        var panel = document.getElementById('side-panel-modules');
        var wanted;
        try { wanted = sessionStorage.getItem(PINNED) === '1'; } catch (e) { return; }
        if (!wanted || !panel || !panel.showPopover || panel.matches(':popover-open')) { return; }
        panel.style.transition = 'none';   // it was already open: no second slide-in
        panel.showPopover();
        panel.querySelector('.side-module-grid').scrollLeft = rowAt;
        // removeAttribute, not an empty value: a left-over style="" would make partial.js redraw the rail every time.
        requestAnimationFrame(function () { requestAnimationFrame(function () { panel.removeAttribute('style'); }); });
    }

    // The module row: arrow buttons and the mouse wheel move it sideways (its scrollbar is hidden to save height).
    document.documentElement.classList.add('side-js');
    var rowAt = 0;   // where the row was, so a redraw of the rail does not jump back to the start
    document.addEventListener('scroll', function (e) {
        if (e.target.classList && e.target.classList.contains('side-module-grid')) { rowAt = e.target.scrollLeft; }
    }, true);
    document.addEventListener('click', function (e) {
        var arrow = e.target.closest ? e.target.closest('[data-side-scroll]') : null;
        if (!arrow) { return; }
        var row = arrow.parentNode.querySelector('.side-module-grid');
        row.scrollBy({ left: Number(arrow.getAttribute('data-side-scroll')) * row.clientWidth * 0.8, behavior: 'smooth' });
    });
    document.addEventListener('wheel', function (e) {
        var row = e.target.closest ? e.target.closest('.side-module-grid') : null;
        if (!row || e.ctrlKey || Math.abs(e.deltaY) <= Math.abs(e.deltaX)) { return; }   // zoom and sideways swipes stay native
        e.preventDefault();
        row.scrollLeft += e.deltaY;
    }, { passive: false });
    document.addEventListener('toggle', function (e) {   // only the button closes it, so this is the user's choice
        if (e.target.id === 'side-panel-modules') { remember(e.newState === 'open'); }
    }, true);
    document.addEventListener('partial:updated', restoreModules);
    window.addEventListener('popstate', function () { setTimeout(restoreModules, 300); });

    // Tickets: the statuses under the button stay open until it is clicked again (remembered for this tab). In the narrow
    // layout they float over the page, so there they close after a choice or a tap elsewhere.
    var TICKETS = 'crc-tickets-open';
    function narrow() { return window.matchMedia('(max-width: 860px)').matches; }
    function restoreTickets() {
        var group = document.getElementById('side-tickets');
        try { if (group && !narrow() && sessionStorage.getItem(TICKETS) === '1') { group.open = true; } } catch (e) { /* storage blocked */ }
    }
    document.addEventListener('toggle', function (e) {
        if (e.target.id !== 'side-tickets' || !e.target.isConnected || narrow()) { return; }
        try { if (e.target.open) { sessionStorage.setItem(TICKETS, '1'); } else { sessionStorage.removeItem(TICKETS); } } catch (err) { /* storage blocked */ }
    }, true);
    document.addEventListener('click', function (e) {
        var group = document.getElementById('side-tickets');
        if (group && group.open && narrow() && (!group.contains(e.target) || e.target.closest('a'))) { group.open = false; }
    });
    document.addEventListener('partial:updated', restoreTickets);
    window.addEventListener('popstate', function () { setTimeout(restoreTickets, 300); });
    restoreTickets();

    document.addEventListener('partial:updated', markActive);
    window.addEventListener('popstate', function () { setTimeout(markActive, 0); });
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', markActive); } else { markActive(); }
    restoreModules();
})();
