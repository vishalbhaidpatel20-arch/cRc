/*
 * The footer shows only on pages whose content is longer than the screen. A page that fits has no footer, so nothing
 * scrolls. One-table list pages never show it: they carry <div data-no-footer> inside <main> (CSS in layouts/app).
 * Without JavaScript the footer is simply there.
 */
(function () {
    var watcher = window.ResizeObserver ? new ResizeObserver(fit) : null;

    function fit() {
        var main = document.querySelector('main');
        var footer = document.querySelector('footer.site');
        if (!main || !footer) { return; }
        // Where the content ends. This does not depend on the footer itself, so hiding it cannot make it flicker.
        var ends = main.getBoundingClientRect().bottom + window.scrollY + parseFloat(getComputedStyle(main).marginBottom);
        footer.hidden = ends <= window.innerHeight + 1;
    }

    // partial.js may replace <main>, so watch the current one after every in-place update.
    function watch() {
        var main = document.querySelector('main');
        if (watcher && main) { watcher.disconnect(); watcher.observe(main); }
        fit();
    }

    window.addEventListener('resize', fit);
    window.addEventListener('load', fit);
    document.addEventListener('partial:updated', watch);
    window.addEventListener('popstate', function () { setTimeout(watch, 300); });
    watch();
})();
