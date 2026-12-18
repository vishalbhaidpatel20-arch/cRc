/*
 * Loaded synchronously in <head>, before the page is painted (see layouts/app.blade.php).
 *
 *  1. Marks the page as script-enabled (<html class="js">). CSS then hides the plain server-rendered table of a data grid
 *     (`html.js .grid-skeleton ~ table[data-grid]`) so the full, unpaginated rows are never painted.
 *  2. Holds the ONE copy of the grid sizing rule. The placeholder uses it immediately, and resources/js/grid.jsx uses it
 *     when the real grid mounts, so both have exactly the same height (no layout jump).
 */
(function () {
    'use strict';

    var SIZES = [6, 10, 20];       // what the pager's "Page Size" dropdown offers; 6 until the user picks another
    var KEY = 'crc-page-size';     // remembered in this browser, for every grid
    var ROW_HEIGHT = 56;  // row height (two lines of text; longer text is clipped)
    var MORE_ROW = 48;    // row height when 10 or 20 rows are chosen: a little smaller, text stays normal size
    var MIN_ROW = 36;     // compressed row: still two lines of smaller text
    var BOTTOM = 26;      // card padding and page margin below a list page's grid
    var CHROME = 93;      // column header (49px) + AG Grid pager bar (42px) + borders (2px)

    document.documentElement.classList.add('js');

    function pageSize() {
        var saved = 0;
        try { saved = Number(localStorage.getItem(KEY)); } catch (e) { /* storage blocked: the default */ }
        return SIZES.indexOf(saved) === -1 ? SIZES[0] : saved;
    }

    window.crcPageSizes = SIZES;
    window.crcSetPageSize = function (size) {
        try { localStorage.setItem(KEY, String(size)); } catch (e) { /* storage blocked: lasts until the next page */ }
    };

    // A grid is as tall as its rows on the page (at most the page size), so a short list gets a short grid. Choosing more
    // rows must not make the page scroll: on a one-table list page (wide screen) the rows are compressed to fit under the
    // filters, and what still does not fit scrolls inside the grid. `el` is the grid or its placeholder.
    window.crcGridLayout = function (total, el) {
        var size = pageSize();
        var rows = Math.max(1, Math.min(total, size));
        var more = size > SIZES[0];                    // 10 or 20 rows chosen
        var rowHeight = more ? MORE_ROW : ROW_HEIGHT;
        var height = rows * rowHeight + CHROME;

        if (el && window.innerWidth > 860 && document.querySelector('main [data-no-footer]')) {
            var room = window.innerHeight - (el.getBoundingClientRect().top + window.pageYOffset) - BOTTOM - CHROME;
            room = Math.max(room, 4 * MIN_ROW);   // a very short window still shows a few rows
            if (more) {
                // Rows keep a readable size; what does not fit under the filters scrolls inside the grid.
                height = Math.min(rows * rowHeight, room) + CHROME;
            } else {
                rowHeight = Math.max(MIN_ROW, Math.min(ROW_HEIGHT, Math.floor(room / rows)));
                height = Math.min(rows * rowHeight, room) + CHROME;
            }
        }

        return { pageSize: size, rowHeight: rowHeight, height: height };
    };

    // Give a placeholder the height its grid will have.
    window.crcFitSkeleton = function (el) {
        el.style.height = window.crcGridLayout(Number(el.getAttribute('data-total')) || 0, el).height + 'px';
    };

    // Safety net: if the grid code never arrives (network error, blocked file), show the plain table instead of
    // leaving the placeholder up for ever.
    setTimeout(function () {
        if (document.querySelector('.grid-skeleton')) { document.documentElement.classList.remove('js'); }
    }, 8000);
})();
