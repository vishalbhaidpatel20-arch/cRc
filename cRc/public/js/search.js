/*
 * Global search in the header (partials/global-search). While typing it asks GET /search?preview=1 for the module in
 * the form (Support Desk or CRM Desk) and shows the list under the box; Enter opens the full results page. Arrow keys
 * move through the results, Escape closes, "/" jumps to the box. Event delegation, because partial.js redraws the form.
 */
(function () {
    var timer = null;
    var seq = 0;

    function parts() {
        var form = document.getElementById('global-search');
        return form ? { form: form, input: form.querySelector('[data-gs-input]'), drop: form.querySelector('[data-gs-drop]') } : null;
    }
    function close() {
        var p = parts();
        if (p) { p.drop.hidden = true; p.form.classList.remove('gs-open'); }
    }
    function load() {
        var p = parts();
        if (!p) { return; }
        var q = p.input.value.trim();
        if (q.length < 2) { close(); return; }
        var mine = ++seq;
        var url = p.form.action + '?preview=1&module=' + encodeURIComponent(p.form.elements.module.value) + '&q=' + encodeURIComponent(q);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : ''; })
            .then(function (html) {
                if (mine !== seq || !html) { return; }   // the newest request wins
                var now = parts();
                if (!now || now.input.value.trim() !== q) { return; }
                now.drop.innerHTML = html;
                now.drop.hidden = false;
                now.form.classList.add('gs-open');
            })
            .catch(function () { /* offline: Enter still opens the results page */ });
    }

    document.addEventListener('input', function (e) {
        if (!e.target.matches || !e.target.matches('[data-gs-input]')) { return; }
        clearTimeout(timer);
        timer = setTimeout(load, 220);
    });
    document.addEventListener('focusin', function (e) {
        if (e.target.matches && e.target.matches('[data-gs-input]') && e.target.value.trim().length >= 2) { load(); }
    });
    document.addEventListener('keydown', function (e) {
        var p = parts();
        if (!p) { return; }
        var t = e.target;
        var typing = t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName);
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) { e.preventDefault(); p.input.focus(); p.input.select(); return; }
        if (!p.form.contains(t)) { return; }
        if (e.key === 'Escape') { close(); p.input.blur(); return; }
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') { return; }
        var items = Array.prototype.slice.call(p.drop.querySelectorAll('a'));
        if (p.drop.hidden || !items.length) { return; }
        e.preventDefault();
        var i = items.indexOf(document.activeElement);
        i = e.key === 'ArrowDown' ? (i + 1) % items.length : (i <= 0 ? items.length - 1 : i - 1);
        items[i].focus();
    });
    document.addEventListener('click', function (e) {
        var p = parts();
        if (!p) { return; }
        if (!p.form.contains(e.target)) { close(); return; }
        if (e.target.closest('[data-gs-drop] a')) { setTimeout(close, 0); }
    });
    document.addEventListener('partial:updated', close);
})();
