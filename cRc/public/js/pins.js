/*
 * Pinned rows on the data tables, like pinned chats: 3 per kind of row (a pinned ticket is on top in every ticket table). Kept ONLY in this browser
 * (localStorage, per signed-in user): nothing goes to the server or the database, so another device has its own pins.
 * Only the kind and the row's number are stored, never names. resources/js/grid.jsx keeps pinned rows on top.
 */
(function () {
    var LIMIT = 3;   // per kind of row
    var NAMES = { company: 'companies', contact: 'contacts', interaction: 'conversations', ticket: 'tickets', user: 'users',
        deleted: 'deleted agents', lead: 'leads', account: 'accounts', crm_contact: 'CRM contacts', deal: 'deals', campaign: 'campaigns', template: 'templates', module: 'modules', notification: 'notifications' };

    function key() {
        var panel = document.getElementById('recent-panel');
        return 'crc-pins-' + (panel ? panel.getAttribute('data-user') : '');
    }

    function read() {
        try {
            var saved = JSON.parse(localStorage.getItem(key()) || '{}');
            return saved && typeof saved === 'object' ? saved : {};
        } catch (e) { return {}; }
    }

    function list(type) {
        var ids = read()[type];
        return Array.isArray(ids) ? ids : [];
    }

    function has(type, id) { return list(type).indexOf(String(id)) !== -1; }

    var hideTimer = null;
    function say(text) {   // a small message at the bottom of the screen, so it is seen wherever the table is
        var toast = document.querySelector('.pin-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'pin-toast';
            toast.setAttribute('role', 'status');
            document.body.appendChild(toast);
        }
        toast.textContent = text;
        toast.hidden = false;
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { toast.hidden = true; }, 3000);
    }

    // Show each button's state. Grid cells are drawn again on paging and sorting, so this runs after every change.
    function paint() {
        document.querySelectorAll('.pin-btn[data-pin]').forEach(function (button) {
            var on = has(button.getAttribute('data-pin'), button.getAttribute('data-id'));
            if (button.classList.contains('on') === on) { return; }
            var label = on ? 'Unpin' : 'Pin to top';
            button.classList.toggle('on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.setAttribute('aria-label', label);
            button.title = label;
            button.querySelector('svg').setAttribute('fill', on ? 'currentColor' : 'none');
        });
    }

    function toggle(type, id) {
        var all = read();
        var ids = list(type);
        var at = ids.indexOf(id);
        if (at !== -1) {
            ids.splice(at, 1);
        } else if (ids.length >= LIMIT) {
            say('You can pin up to ' + LIMIT + ' ' + NAMES[type] + '. Unpin one first.');
            return;
        } else {
            ids.push(id);
        }
        all[type] = ids;
        try { localStorage.setItem(key(), JSON.stringify(all)); } catch (e) { say('This browser does not allow saving pins.'); return; }
        say(at !== -1 ? 'Unpinned.' : 'Pinned to the top.');
        paint();
        document.dispatchEvent(new CustomEvent('pins:changed'));
    }

    window.crcPins = { has: has };

    document.addEventListener('click', function (e) {
        var button = e.target.closest ? e.target.closest('.pin-btn[data-pin]') : null;
        if (button) { toggle(button.getAttribute('data-pin'), button.getAttribute('data-id')); }
    });

    var queued = false;
    new MutationObserver(function () {
        if (queued) { return; }
        queued = true;
        requestAnimationFrame(function () { queued = false; paint(); });
    }).observe(document.body, { childList: true, subtree: true });

    paint();
    document.dispatchEvent(new CustomEvent('pins:changed'));   // a grid that mounted first re-orders itself
})();
