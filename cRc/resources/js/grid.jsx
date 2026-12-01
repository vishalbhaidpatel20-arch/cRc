import React from 'react';
import { createRoot } from 'react-dom/client';
import { AgGridReact } from 'ag-grid-react';
import { AllCommunityModule, ModuleRegistry, themeQuartz } from 'ag-grid-community';

ModuleRegistry.registerModules([AllCommunityModule]);

// One look for every grid, in the app's blues (header #12307a / #2f80ed). Sizes (row 56px, header and pager) are NOT
// changed here: public/js/grid-size.js computes the grid height from them.
const crcTheme = themeQuartz.withParams({
    fontFamily: 'inherit',
    fontSize: 14,
    foregroundColor: '#1f2933',
    accentColor: '#2f80ed',
    borderColor: '#e3e9f5',
    wrapperBorderRadius: 12,
    headerBackgroundColor: '#f2f6fd',
    headerTextColor: '#12307a',
    headerFontWeight: 600,
    headerColumnResizeHandleColor: '#c9d6ee',
    oddRowBackgroundColor: '#fafcff',
    rowHoverColor: '#eef4ff',
    rowBorder: { color: '#edf1f8' },
    columnBorder: false,
    cellHorizontalPaddingScale: 1.1,
    iconColor: '#5b6b86',
});

// host element -> { root, columns, flex, rows }, so a grid can be re-laid-out on resize and unmounted when partial.js
// swaps its area out.
const grids = new Map();

function Cell({ html, text }) {
    // The HTML comes from our own server-rendered table cells (already escaped by Blade).
    return (
        <span
            title={text}
            // minWidth/maxWidth: the cell is a flex container, and a flex item will not shrink below its text, so without them
            // long text stays on one line and is cut off instead of wrapping onto the second line.
            style={{ display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden', lineHeight: 1.35, minWidth: 0, width: '100%', overflowWrap: 'break-word', whiteSpace: 'normal' }}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}

// Pixel width a column needs so that none of its cells has to break inside a word, pill or `.nw` (no-wrap) span.
function unbreakableWidth(rows, i) {
    const CHAR = 7.4; // average glyph width at 14px, a little generous
    const EXTRA = 48; // cell padding (both sides) plus pill padding
    let longest = 0;
    let icon = 0;
    rows.forEach((row) => {
        const text = row.text[i] || '';
        // On wide screens a name that is a link ("Rudra Kapoor") stays on one line; a tag beside it may go to the second
        // line. The same on tablets and phones, where the grid scrolls sideways anyway and a two-line name pushed the tag
        // ("Primary") out of the row. In between, names wrap, or the last columns would be pushed out of view.
        const link = row.html[i].match(/<a\s[^>]*>([^<]{1,24})<\/a>/);
        if (link && (window.innerWidth >= 1440 || window.innerWidth < 900)) longest = Math.max(longest, link[1].trim().length);
        if (row.html[i].includes('<svg') && row.html[i].includes('class="nw"')) icon = 24; // channel icon before its label
        const hasNoWrap = row.html[i].includes('class="nw"') || row.html[i].includes('class="pill');
        const len = hasNoWrap && !/\s{2,}/.test(text) && text.split(' ').length <= 3 ? text.length : Math.max(0, ...text.split(' ').map((w) => w.length));
        longest = Math.max(longest, len);
    });
    return longest === 0 ? 0 : Math.round(longest * CHAR) + EXTRA + icon;
}

const isPinned = (row) => Boolean(row.pin && window.crcPins && window.crcPins.has(row.pin.type, row.pin.id));

function Grid({ columns, heads, flex, rows, pageSize, rowHeight }) {
    const columnDefs = React.useMemo(
        () =>
            columns.map((title, i) => ({
                colId: 'c' + i,
                headerName: title,
                valueGetter: (p) => p.data.text[i],
                cellRenderer: (p) => <Cell html={p.data.html[i]} text={p.data.text[i]} />,
                sortable: title !== '' && !heads[i].hasAttribute('data-nosort'),
                unSortIcon: true, // sortable columns always show the up/down arrows, so people know they can click them
                headerTooltip: title !== '' && !heads[i].hasAttribute('data-nosort') ? `Sort by ${title}` : undefined,
                comparator: (x, y) => String(x).localeCompare(String(y), undefined, { numeric: true, sensitivity: 'base' }),
                suppressHeaderMenuButton: true,
                flex: flex[i],
                // Wide enough for the whole header text plus its sort arrows, so no column name is cut to "Follo...".
                // Also wide enough for the longest piece of cell text that must not break: one word (so an email or a
                // "Customization" pill is never split or clipped) or a whole `.nw` span (e.g. "Overdue 17 Nov").
                minWidth: Math.max(title === '' ? 150 : Math.max(flex[i] < 1 ? 80 : 110, Math.round(title.length * 8.5) + 52), unbreakableWidth(rows, i),
                    // A dropdown with its button (inline assign) needs room, or on small screens the dropdown is unreadable. Not on
                    // wider screens: there it would force scrollbars onto the dashboard queue, which fits without it.
                    window.innerWidth <= 1100 && rows.some((row) => row.html[i].includes('<select')) ? 270 : 0)
                    // Room for the pin button at the right edge of the cell.
                    + (rows.some((row) => row.html[i].includes('pin-btn')) ? 32 : 0),
                cellStyle: { display: 'flex', alignItems: 'center' },
            })),
        [columns, heads, flex, rows],
    );

    // Pinned rows (public/js/pins.js, browser only) stay on top, also after the user sorts a column.
    const postSortRows = React.useCallback(({ nodes }) => {
        const top = nodes.filter((n) => isPinned(n.data));
        if (top.length) nodes.splice(0, nodes.length, ...top, ...nodes.filter((n) => !isPinned(n.data)));
    }, []);

    const api = React.useRef(null);
    React.useEffect(() => {
        const reorder = () => {
            if (!api.current || api.current.isDestroyed()) return;
            api.current.refreshClientSideRowModel('sort');
            api.current.redrawRows();
            api.current.paginationGoToFirstPage();
        };
        document.addEventListener('pins:changed', reorder);
        return () => document.removeEventListener('pins:changed', reorder);
    }, []);

    // After a create the new row is highlighted: jump to the page that holds it.
    const onFirstDataRendered = React.useCallback((e) => {
        let target = null;
        e.api.forEachNode((node) => {
            if (!target && node.data.cls && node.data.cls.includes('row-new')) target = node;
        });
        if (target) e.api.ensureNodeVisible(target);
    }, []);

    return (
        <AgGridReact
            theme={crcTheme}
            columnDefs={columnDefs}
            rowData={rows}
            rowHeight={rowHeight}
            pagination={true}
            paginationPageSize={pageSize}
            paginationPageSizeSelector={window.crcPageSizes} // "Page Size" in the pager: 6, 10 or 20
            onPaginationChanged={(e) => {
                const size = e.api.paginationGetPageSize();
                if (!e.newPageSize || size === pageSize) return;
                window.crcSetPageSize(size);
                // Every grid takes the new size and height (after this event has finished).
                setTimeout(() => grids.forEach((g, host) => host.isConnected && render(host)), 0);
            }}
            getRowId={(p) => p.data.id}
            getRowClass={(p) => (isPinned(p.data) ? p.data.cls + ' row-pinned' : p.data.cls)}
            onGridReady={(e) => (api.current = e.api)}
            onFirstDataRendered={onFirstDataRendered}
            postSortRows={postSortRows}
            suppressCellFocus={true}
            animateRows={false}
        />
    );
}

// The sizing rule lives in public/js/grid-size.js (window.crcGridLayout), shared with the placeholder that holds the
// grid's place while this code loads, so the two always have the same height.

function render(host) {
    const g = grids.get(host);
    const l = window.crcGridLayout(g.rows.length, host);
    host.style.height = l.height + 'px';
    host.classList.toggle('grid-compact', l.rowHeight < 50); // one line per cell (CSS in layouts/app)
    g.root.render(<Grid key={l.pageSize + '-' + l.rowHeight} columns={g.columns} heads={g.heads} flex={g.flex} rows={g.rows} pageSize={l.pageSize} rowHeight={l.rowHeight} />);
}

// The row's pin button, if the table has a pin column.
function pinOf(tr) {
    const button = tr.querySelector('.pin-btn[data-pin]');
    return button ? { type: button.dataset.pin, id: button.dataset.id } : null;
}

// Turn each <table data-grid> into a grid; the plain table stays in the page for visitors without JavaScript.
export function mountGrids(scope = document) {
    // Forget grids whose area was replaced (their host is no longer in the page).
    grids.forEach((g, host) => {
        if (!host.isConnected) {
            g.root.unmount();
            grids.delete(host);
        } else {
            render(host);
        }
    });

    scope.querySelectorAll('table[data-grid]').forEach((table, n) => {
        const area = table.closest('[data-region]');
        if (area && area._srcHtml === undefined) area._srcHtml = area.innerHTML; // server HTML, before the grid replaces it
        const heads = [...table.querySelector('tr').querySelectorAll('th')];
        const columns = heads.map((th) => th.textContent.trim());
        const flex = heads.map((th) => Number(th.dataset.flex) || 1); // <th data-flex="3"> asks for a wider column
        const rows = [];

        table.querySelectorAll('tr').forEach((tr, r) => {
            const cells = tr.querySelectorAll(':scope > td');
            if (cells.length !== columns.length) return; // header row or an "empty" message row
            rows.push({
                id: tr.id || 'row-' + n + '-' + r,
                cls: tr.className,
                pin: pinOf(tr),
                text: [...cells].map((td) => td.textContent.replace(/\s+/g, ' ').trim()),
                html: [...cells].map((td) => td.innerHTML),
            });
        });

        if (rows.length === 0) return; // nothing to show: keep the table with its message

        // Mount inside the placeholder that has held this grid's place (same height, so nothing jumps).
        let host = table.previousElementSibling;
        while (host && !host.classList.contains('grid-skeleton')) host = host.previousElementSibling;
        if (host) {
            host.className = 'grid-host';
            host.removeAttribute('aria-hidden');
            host.replaceChildren();
            const script = table.previousElementSibling;
            if (script && script.tagName === 'SCRIPT') script.remove();
            table.remove();
        } else {
            host = document.createElement('div');
            host.className = 'grid-host';
            table.replaceWith(host);
        }
        grids.set(host, { root: createRoot(host), columns, heads: heads.map((th) => ({ hasAttribute: (n) => th.hasAttribute(n) })), flex, rows });
        render(host);
    });
}
