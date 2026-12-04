/*
 * Partial page refresh (no framework, no build step).
 *
 * Forms and same-page links are sent with fetch(); the server answers with its normal full page, and only the
 * areas marked data-region="name" that actually changed are swapped in the current page. The header, the filter
 * bars, anything the user is typing in and every untouched area stay exactly as they are.
 *
 * Opt out with data-no-ajax on a form or link. Without JavaScript everything still works as plain pages.
 */
(function () {
    'use strict';

    // ---------- helpers ----------

    function regionsOf(root) {
        var map = {};
        root.querySelectorAll('[data-region]').forEach(function (el) { map[el.getAttribute('data-region')] = el; });
        return map;
    }

    // Scripts that arrive through innerHTML do not run: replace them with fresh ones so pop-ups and the
    // template picker are wired up again inside a swapped area.
    function runScripts(container) {
        container.querySelectorAll('script').forEach(function (old) {
            var s = document.createElement('script');
            s.text = old.textContent;
            old.replaceWith(s);
        });
    }

    // The left sidebar (#side-menu) is redrawn after each navigation, but only its active marks change. Rebuilding it would
    // restart the logo animations and drop hover and scroll state, so patch the attributes and text that differ instead.
    // Returns false (nothing touched) when the two trees differ in shape; the caller then replaces the contents.
    function sameShape(a, b) {
        if (a.childNodes.length !== b.childNodes.length) { return false; }
        for (var i = 0; i < a.childNodes.length; i++) {
            var x = a.childNodes[i], y = b.childNodes[i];
            if (x.nodeType !== y.nodeType || x.nodeName !== y.nodeName) { return false; }
            if (x.nodeType === 1 && !sameShape(x, y)) { return false; }
        }
        return true;
    }
    function patch(a, b) {
        for (var i = 0; i < a.childNodes.length; i++) {
            var x = a.childNodes[i], y = b.childNodes[i];
            if (x.nodeType === 3) { if (x.nodeValue !== y.nodeValue) { x.nodeValue = y.nodeValue; } continue; }
            if (x.nodeType !== 1) { continue; }
            Array.prototype.slice.call(x.attributes).forEach(function (at) { if (!y.hasAttribute(at.name)) { x.removeAttribute(at.name); } });
            Array.prototype.slice.call(y.attributes).forEach(function (at) {
                if (at.name === 'class') {
                    // "open" on a module is the user's own pin (sidebar.js): keep it as it is.
                    var cls = at.value.split(/\s+/).filter(function (c) { return c && c !== 'open'; });
                    var serverOpen = (' ' + at.value + ' ').indexOf(' open ') > -1;
                    if (serverOpen || (x.classList.contains('open') && x.classList.contains('side-item'))) { cls.push('open'); }
                    var next = cls.join(' ');
                    if (x.getAttribute('class') !== next) { x.setAttribute('class', next); }
                } else if (x.getAttribute(at.name) !== at.value) {
                    x.setAttribute(at.name, at.value);
                }
            });
            if (x.nodeName === 'svg' || x.namespaceURI === 'http://www.w3.org/2000/svg') { continue; }   // same drawing, nothing to patch
            patch(x, y);
        }
    }
    function morph(cur, inc) {
        if (cur.id !== 'side-menu' || !sameShape(cur, inc)) { return false; }
        patch(cur, inc);
        return true;
    }

    function sameOrigin(url) { return url.origin === location.origin; }

    function setBusy(on) { document.documentElement.classList.toggle('ajax-busy', on); }

    function resetSubmit(form) {
        delete form.dataset.busy;
        form.querySelectorAll('[data-submit]').forEach(function (b) {
            b.disabled = false;
            if (b.dataset.label) { b.textContent = b.dataset.label; }
        });
    }

    function showErrorPage(html) {
        document.open();
        document.write(html);
        document.close();
    }

    // ---------- applying a response ----------

    // Page-specific CSS lives in <head> (a <style> or stylesheet <link> pushed by the page). Moving to another page in place
    // swaps only <main>, so add any style the current document does not have yet (the same one is never added twice).
    function addPageStyles(doc) {
        var have = {};
        document.head.querySelectorAll('style, link[rel="stylesheet"]').forEach(function (el) {
            have[el.tagName === 'STYLE' ? 's:' + el.textContent : 'l:' + el.href] = true;
        });
        doc.head.querySelectorAll('style, link[rel="stylesheet"]').forEach(function (el) {
            var key = el.tagName === 'STYLE' ? 's:' + el.textContent : 'l:' + el.href;
            if (have[key]) { return; }
            have[key] = true;
            document.head.appendChild(document.importNode(el, true));
        });
    }

    // Returns true when the page was updated in place.
    function applyDocument(doc, opts) {
        var current = regionsOf(document);
        var incoming = regionsOf(doc);
        var keys = Object.keys(incoming);
        var swapped = [];

        var sameLayout = !!document.querySelector('header') === !!doc.querySelector('header');
        if (!sameLayout) { return false; }

        // Moving to a different page swaps the whole content area; staying on the page swaps only what changed.
        var compatible = !opts.crossPage && keys.length > 0 && keys.length === Object.keys(current).length
            && keys.every(function (k) { return current[k]; });

        if (compatible) {
            keys.forEach(function (k) {
                // Unchanged: do not touch it. A data grid replaces its raw table, so compare with the server HTML it was built from.
                var shown = current[k]._srcHtml !== undefined ? current[k]._srcHtml : current[k].innerHTML;
                if (shown === incoming[k].innerHTML) { return; }
                current[k].innerHTML = incoming[k].innerHTML;
                current[k]._srcHtml = incoming[k].innerHTML;
                runScripts(current[k]);
                swapped.push(current[k]);
            });
        } else {
            // A different kind of page (for example a redirect elsewhere): swap the content area only.
            var main = document.querySelector('main');
            var newMain = doc.querySelector('main');
            if (!main || !newMain) { return false; }
            addPageStyles(doc);   // the new page's own CSS (@push('assets') in <head>) must come along, or it shows unstyled
            main.innerHTML = newMain.innerHTML;
            runScripts(main);
            swapped.push(main);
        }

        // Small areas outside <main> that show live data (the left sidebar's counts and active tile): data-sync + an id.
        doc.querySelectorAll('[data-sync][id]').forEach(function (nd) {
            var cd = document.getElementById(nd.id);
            if (cd && cd.innerHTML !== nd.innerHTML && !morph(cd, nd)) { cd.innerHTML = nd.innerHTML; }
        });

        // Pop-ups that live outside the swapped areas: refresh the one that was submitted (fresh fields, or the
        // same fields with their errors), then open or close it the way the server decided.
        if (opts.dialogId) {
            doc.querySelectorAll('dialog.modal').forEach(function (nd) {
                var cd = document.getElementById(nd.id);
                if (!cd || swapped.some(function (r) { return r.contains(cd); })) { return; }
                var cf = cd.querySelector('[data-modal-form]');
                var nf = nd.querySelector('[data-modal-form]');
                if (cf && nf && cf.innerHTML !== nf.innerHTML) { cf.innerHTML = nf.innerHTML; }
            });
            var submitted = document.getElementById(opts.dialogId);
            var fresh = doc.getElementById(opts.dialogId);
            if (submitted && typeof submitted.showModal === 'function') {
                if (fresh && fresh.hasAttribute('data-open')) {
                    if (!submitted.open) { submitted.showModal(); }
                } else if (submitted.open) {
                    submitted.close();
                }
            }
        }
        return true;
    }

    // ---------- sending ----------

    var seq = 0;

    function send(url, init, opts) {
        var mine = ++seq;
        setBusy(true);
        return fetch(url, init).then(function (res) {
            if (opts.latestOnly && mine !== seq) { return; }   // a newer search was sent meanwhile: drop this reply
            if (res.status === 419) { location.reload(); return; }   // session/CSRF expired
            return res.text().then(function (html) {
                if (opts.latestOnly && mine !== seq) { return; }
                if (!res.ok) { showErrorPage(html); return; }
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var finalUrl = res.url || String(url);
                opts.crossPage = !!opts.forceMain || new URL(finalUrl, location.href).pathname !== location.pathname;
                if (!applyDocument(doc, opts)) { location.href = finalUrl; return; }
                if (doc.title) { document.title = doc.title; }
                if (finalUrl !== location.href && opts.history !== false) {
                    var state = { partial: true };
                    if (opts.push) { history.pushState(state, '', finalUrl); } else { history.replaceState(state, '', finalUrl); }
                }
                if (opts.crossPage) { window.scrollTo(0, 0); }
                document.dispatchEvent(new CustomEvent('partial:updated'));   // lets the data grid mount on new tables
            });
        }).finally(function () { setBusy(false); });
    }

    // ---------- forms ----------

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) { return; }
        if (form.hasAttribute('data-no-ajax') || (form.target && form.target !== '_self')) { return; }
        var action = new URL(form.getAttribute('action') || location.href, location.href);
        if (!sameOrigin(action) || !window.fetch || !window.FormData) { return; }

        e.preventDefault();
        var isGet = (form.getAttribute('method') || 'GET').toUpperCase() === 'GET';
        if (!isGet && form.dataset.busy) { return; }   // one click, one record (searches may overlap: the newest wins)
        form.dataset.busy = '1';

        var data;
        try { data = new FormData(form, e.submitter); } catch (err) { data = new FormData(form); }
        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        var init = { credentials: 'same-origin', cache: 'no-cache' };
        var url = action;
        if (method === 'GET') {
            action.search = new URLSearchParams(data).toString();
        } else {
            init.method = 'POST';
            init.body = data;
        }
        var dialog = form.closest('dialog');

        var auto = !!form.dataset.auto; delete form.dataset.auto;   // auto-search replaces the history entry instead of piling up new ones
        send(url, init, { push: method === 'GET' && !auto, latestOnly: method === 'GET', dialogId: dialog ? dialog.id : null })
            .catch(function () { form.submit(); })       // network trouble: fall back to the normal page
            .finally(function () { resetSubmit(form); });
    });

    // ---------- auto search ----------
    // Filter bars (GET forms with class "filters") apply as you type or change a field: no Search button needed.

    var typing = null;
    function autoSubmit(form) { form.dataset.auto = '1'; if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); } }

    document.addEventListener('input', function (e) {
        var el = e.target, form = el.form;
        if (!form || !form.matches('form.filters[method="GET" i]') || el.tagName !== 'INPUT') { return; }
        if (el.type === 'checkbox' || el.type === 'date' || el.type === 'radio') { return; }   // handled by "change"
        clearTimeout(typing);
        typing = setTimeout(function () { autoSubmit(form); }, 300);
    });

    document.addEventListener('change', function (e) {
        var el = e.target, form = el.form;
        if (!form || !form.matches('form.filters[method="GET" i]')) { return; }
        if (el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'date' || el.type === 'radio') {
            clearTimeout(typing);
            autoSubmit(form);
        }
    });

    // ---------- links ----------

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a') : null;
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }

        // "+ New ..." / "Edit" links open their pop-up (the href is the no-JavaScript fallback).
        var modalId = a.getAttribute('data-modal');
        if (modalId) {
            var dialog = document.getElementById(modalId);
            if (dialog && typeof dialog.showModal === 'function') {
                e.preventDefault();
                if (!dialog.open) { dialog.showModal(); }
            }
            return;
        }

        // Every other link on this site loads in place: same page (pagination, filters) refreshes only the changed
        // areas, another page swaps just the content area. The header and the script stay.
        if (!a.getAttribute('href') || a.target || a.hasAttribute('download') || a.hasAttribute('data-no-ajax')) { return; }
        var url = new URL(a.href, location.href);
        if (!sameOrigin(url) || !window.fetch) { return; }
        if (url.pathname === location.pathname && url.search === location.search && url.hash) { return; }   // jump to #anchor

        e.preventDefault();
        // data-swap-main: swap the whole content area even on the same page (side menu links change the filter bar too).
        send(url, { credentials: 'same-origin', cache: 'no-cache' }, { push: true, dialogId: null, forceMain: a.hasAttribute('data-swap-main') })
            .catch(function () { location.href = url.href; });
    });

    // Back/forward: load that address in place too (the browser has already changed the address bar).
    history.replaceState({ partial: true }, '', location.href);
    window.addEventListener('popstate', function (e) {
        if (!e.state || !e.state.partial) { return; }
        var url = location.href;
        send(url, { credentials: 'same-origin', cache: 'no-cache' }, { push: false, history: false, forceMain: true, dialogId: null })
            .catch(function () { location.reload(); });
    });
})();
