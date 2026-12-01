/*
 * "My profile" as a pop-up over whatever page you are on (from the account menu in the header and the phone menu):
 * the details are edited and saved right there. The content is the block on the /account page, so there is one source.
 * Without JavaScript the links simply open /account.
 */
(function () {
    'use strict';

    var tag = document.getElementById('me-js');
    var dialog = document.createElement('dialog');
    if (!tag || typeof dialog.showModal !== 'function' || !window.fetch) { return; }

    var url = tag.getAttribute('data-url');
    dialog.id = 'me-modal';
    dialog.className = 'modal';
    dialog.setAttribute('aria-label', 'My profile');
    dialog.innerHTML = '<button type="button" class="modal-x me-x" data-me-close aria-label="Close">&times;</button><div class="me" data-me-body></div>';
    document.body.appendChild(dialog);
    var body = dialog.querySelector('[data-me-body]');

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }

    function say(text) {
        body.replaceChildren(el('p', 'muted', text));
    }

    // The stand-alone page may be open underneath with the same fields: keep ids in the pop-up unique.
    function ownIds(root) {
        root.querySelectorAll('[id]').forEach(function (n) { n.id = 'pop-' + n.id; });
        root.querySelectorAll('label[for]').forEach(function (l) { l.htmlFor = 'pop-' + l.htmlFor; });
    }

    function show(doc) {
        var profile = doc.querySelector('[data-region="profile"]');
        if (!profile) { location.href = url; return; }   // signed out, or something unexpected: go to the real page

        var view = el('div');
        var flash = doc.querySelector('[data-region="flash"]');
        if (flash && flash.textContent.trim()) { view.appendChild(el('div', 'me-note', flash.textContent.trim())); }
        view.insertAdjacentHTML('beforeend', profile.innerHTML);
        view.setAttribute('data-me-view', '');
        if (doc.querySelector('.me .danger')) {
            var more = el('a', 'me-more', 'Delete my account...');
            more.href = url;
            more.setAttribute('data-me-leave', '');
            view.appendChild(more);
        }
        ownIds(view);
        body.replaceChildren(view);
        dialog.scrollTop = 0;   // the "saved" or "sent for approval" line is at the top

        // The header (photo, name, menu) and, if it is the page underneath, the profile itself.
        ['who-name', 'who-photo', 'menu-card', 'menu-name', 'menu-photo', 'menu-info'].forEach(function (id) {
            var fresh = doc.getElementById(id), shown = document.getElementById(id);
            if (fresh && shown && shown.innerHTML !== fresh.innerHTML) { shown.innerHTML = fresh.innerHTML; }
        });
        var under = document.querySelector('main [data-region="profile"]');
        if (under) { under.innerHTML = profile.innerHTML; }
    }

    function load(address, init) {
        init = init || {};
        init.credentials = 'same-origin';
        init.cache = 'no-cache';
        init.referrer = url;   // a refused save is sent back here, not to the page underneath
        return fetch(address, init).then(function (res) {
            if (res.status === 419) { location.reload(); return; }
            if (res.status === 429) { say('Too many tries. Wait a minute and try again.'); return; }
            // Never leave the page because something failed (the user does not want a page opened): say so here.
            if (!res.ok) { say('Your profile could not be loaded (error ' + res.status + '). Close this and try again.'); return; }
            return res.text().then(function (html) { show(new DOMParser().parseFromString(html, 'text/html')); });
        }).catch(function () { say('Could not reach the server. Close this and try again.'); });
    }

    // Anything chosen in the account menu closes it (the header is not reloaded when pages change in place).
    document.addEventListener('click', function (e) {
        var menu = document.getElementById('user-menu');
        if (menu && menu.matches(':popover-open') && e.target.closest('#user-menu a')) { menu.hidePopover(); }
    }, true);

    // Capture phase: runs before partial.js, which then leaves a handled click alone.
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-me-open]') : null;
        if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        e.preventDefault();
        var menu = document.getElementById('nav-links');
        if (menu && menu.matches(':popover-open')) { menu.hidePopover(); }
        say('Loading...');
        if (!dialog.open) { dialog.showModal(); }
        load(url);
    }, true);

    dialog.addEventListener('click', function (e) {
        // "Delete my account..." also closes it, and then the link goes to the page.
        if (e.target === dialog || e.target.closest('[data-me-close], [data-me-leave]')) { dialog.close(); }
    });

    // On the /account page itself: typed passwords must not stay behind after a save.
    document.addEventListener('partial:updated', function () {
        document.querySelectorAll('main .me [data-region="profile"] input[type="password"]').forEach(function (i) { i.value = ''; });
    });

    // Save and "Cancel request" stay in the pop-up (preventDefault keeps partial.js out of it).
    dialog.addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        if (form.dataset.busy) { return; }
        form.dataset.busy = '1';
        load(form.action, { method: 'POST', body: new FormData(form) }).then(function () { delete form.dataset.busy; });
    });

    // Nothing typed (passwords above all) stays behind.
    dialog.addEventListener('close', function () { body.replaceChildren(); });
})();
