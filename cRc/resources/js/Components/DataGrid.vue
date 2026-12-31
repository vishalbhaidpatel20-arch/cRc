<script>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, useAttrs, watch } from 'vue';
import { AgGridVue } from 'ag-grid-vue3';
import {
    CellStyleModule,
    ClientSideRowModelApiModule,
    ClientSideRowModelModule,
    ModuleRegistry,
    PaginationModule,
    RowApiModule,
    RowStyleModule,
    ScrollApiModule,
    TooltipModule,
    themeQuartz,
} from 'ag-grid-community';
import PinnedCell from './PinnedCell.vue';
import { usePins } from './pins';

ModuleRegistry.registerModules([
    CellStyleModule,
    ClientSideRowModelApiModule,
    ClientSideRowModelModule,
    PaginationModule,
    RowApiModule,
    RowStyleModule,
    ScrollApiModule,
    TooltipModule,
]);

const pageSizes = [6, 10, 20];
const preferredSize = ref(pageSizes[0]);
if (!import.meta.env.SSR) {
    try {
        const saved = Number(localStorage.getItem('crc-page-size'));
        if (pageSizes.includes(saved)) preferredSize.value = saved;
    } catch { /* Use the default while storage is unavailable. */ }
}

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

</script>

<script setup>
const props = defineProps({ expanded: Boolean, fillPage: Boolean, sizeTarget: String });
const { pins, has } = usePins();
const attrs = useAttrs();
const table = ref();
const host = ref();
const availableHeight = ref(Infinity);
const rowViewportHeight = ref(0);
let viewportObserver;
let layoutObserver;
let measureFrame;
function measureAvailableHeight() {
    const pageTop = host.value.getBoundingClientRect().top + window.scrollY;
    availableHeight.value = Math.floor(window.innerHeight - pageTop - 16);
}
watch(() => props.expanded, measureAvailableHeight, { flush: 'post' });
const api = shallowRef();
const columnDefs = shallowRef([]);
const records = shallowRef([]);
const embeddedSize = computed(() => Number(attrs['data-page-size']) || 0);
const initialPageSize = preferredSize.value;
let lastSize = initialPageSize;
let lastPage = 0;
const layout = computed(() => {
    if (!records.value.length) return null;
    const compact = !embeddedSize.value && preferredSize.value >= 10;
    if (props.expanded) {
        const rowHeight = preferredSize.value === 6 ? 34 : Math.max(34, Math.floor(rowViewportHeight.value / preferredSize.value));
        return { compact: rowHeight < 42, autoHeight: false, rowHeight, height: Math.max(116, availableHeight.value) };
    }
    const visibleRows = embeddedSize.value || (props.fillPage ? preferredSize.value : Math.min(preferredSize.value, 10));
    const rowCount = Math.min(records.value.length, visibleRows);
    // Reserve room for the header, pager and a horizontal scrollbar on narrow lists.
    const fittingRowHeight = Math.floor((availableHeight.value - 112) / rowCount);
    const rowHeight = compact ? Math.max(32, Math.min(40, fittingRowHeight)) : 56;
    const autoHeight = compact && (preferredSize.value === 10 || records.value.length <= 10);
    // The column header, pager and borders take 93px in the Quartz theme.
    const naturalHeight = rowCount * rowHeight + 93;
    const height = compact && !autoHeight
        ? Math.max(112 + rowHeight, Math.min(naturalHeight, availableHeight.value))
        : naturalHeight;
    return { compact, autoHeight, rowHeight, height };
});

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

const isPinned = row => Boolean(row.pin && has(row.pin.type, row.pin.id));

// Keep inputs and inline actions as DOM nodes. Never interpolate user values into HTML.
function renderCell(row, i) {
    const wrapper = document.createElement('span');
    wrapper.className = 'desk-cell';
    wrapper.title = row.text[i];
    for (const node of row.cells[i].childNodes) wrapper.append(node.cloneNode(true));
    return wrapper;
}

function definitions(heads, rows) {
    const columns = heads.map(th => th.textContent.trim());
    const flex = heads.map(th => Number(th.dataset.flex) || 1);
    return columns.map((title, i) => ({
        colId: 'c' + i,
        headerName: title,
        valueGetter: (p) => p.data.text[i],
        cellRenderer: (p) => renderCell(p.data, i),
        cellRendererSelector: p => p.data.pin?.column === i ? { component: PinnedCell } : undefined,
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
    }));
}

function pinFirst({ nodes }) {
    const top = nodes.filter(node => isPinned(node.data));
    if (top.length) nodes.splice(0, nodes.length, ...top, ...nodes.filter(node => !isPinned(node.data)));
}

function refreshPins() {
    if (!api.value || api.value.isDestroyed()) return;
    api.value.refreshClientSideRowModel('sort');
    api.value.redrawRows();
    api.value.paginationGoToFirstPage();
}

watch(pins, refreshPins);

watch(preferredSize, size => {
    if (!embeddedSize.value && api.value && (props.expanded || api.value.paginationGetPageSize() !== size)) {
        api.value.setGridOption('paginationPageSize', size);
    }
});

function paginationChanged(event) {
    if (embeddedSize.value || props.expanded) return;
    const size = event.api.paginationGetPageSize();
    if (size === lastSize) {
        lastPage = event.api.paginationGetCurrentPage();
        return;
    }
    // AG Grid resets to page one before announcing the new size.
    if (!event.newPageSize || !pageSizes.includes(size)) return;
    lastSize = size;
    lastPage = Math.min(lastPage, Math.max(0, event.api.paginationGetTotalPages() - 1));
    event.api.paginationGoToPage(lastPage);
    preferredSize.value = size;
    try { localStorage.setItem('crc-page-size', String(size)); } catch { /* Keep the in-memory choice. */ }
}

function chooseExpandedSize(event) {
    const size = Number(event.target.value);
    lastSize = size;
    preferredSize.value = size;
    try { localStorage.setItem('crc-page-size', String(size)); } catch { /* Keep the in-memory choice. */ }
}

function showNew(event) {
    if (props.sizeTarget && !viewportObserver) {
        const viewport = host.value.querySelector('.ag-grid-viewport');
        const header = host.value.querySelector('.ag-header');
        viewportObserver = new ResizeObserver(() => {
            rowViewportHeight.value = viewport.clientHeight - header.offsetHeight;
        });
        viewportObserver.observe(viewport);
        viewportObserver.observe(header);
    }
    event.api.forEachNode(node => {
        if (node.data.cls.includes('row-new')) event.api.ensureNodeVisible(node);
    });
}

onMounted(() => {
    const source = table.value;
    const heads = [...source.querySelectorAll('th')];
    const rows = [];
    for (const tr of source.rows) {
        const cells = [...tr.querySelectorAll(':scope > td')];
        if (!heads.length || cells.length !== heads.length) continue;
        const button = tr.querySelector('[data-pin]');
        rows.push({
            id: tr.id || 'row-' + rows.length,
            cls: tr.className,
            pin: button && { type: button.dataset.pin, id: button.dataset.id, column: button.closest('td').cellIndex },
            text: cells.map(cell => cell.textContent.replace(/\s+/g, ' ').trim()),
            html: cells.map(cell => cell.innerHTML),
            cells,
        });
    }
    if (!rows.length) return;
    if (!embeddedSize.value) {
        measureAvailableHeight();
        layoutObserver = new ResizeObserver(() => {
            cancelAnimationFrame(measureFrame);
            measureFrame = requestAnimationFrame(measureAvailableHeight);
        });
        layoutObserver.observe(host.value.closest('main') || host.value.parentElement);
        window.addEventListener('resize', measureAvailableHeight);
    }
    records.value = rows;
    columnDefs.value = definitions(heads, rows);
});
onBeforeUnmount(() => {
    viewportObserver?.disconnect();
    layoutObserver?.disconnect();
    cancelAnimationFrame(measureFrame);
    window.removeEventListener('resize', measureAvailableHeight);
});
</script>

<template>
    <div ref="host" :class="{ 'grid-host': layout, 'grid-compact': layout?.compact, 'grid-expanded': expanded && layout }"
        :style="layout && { [layout.autoHeight ? 'minHeight' : 'height']: layout.height + 'px' }">
        <table v-if="!layout" ref="table" class="list" data-grid><slot /></table>
        <Teleport v-if="layout && expanded" :to="sizeTarget">
        <label class="expanded-size">
            <select aria-label="Page size" :value="preferredSize" @change="chooseExpandedSize">
                <option v-for="size in pageSizes" :key="size" :value="size">{{ size === 6 ? '6 (fit to screen)' : size }}</option>
            </select>
        </label>
        </Teleport>
        <AgGridVue v-if="layout" style="width:100%" :style="{ height: layout.autoHeight ? 'auto' : '100%' }"
            :dom-layout="layout.autoHeight ? 'autoHeight' : 'normal'"
            :theme="crcTheme" :column-defs="columnDefs" :row-data="records" :row-height="layout.rowHeight"
            :pagination="true" :pagination-page-size="embeddedSize || initialPageSize" :pagination-page-size-selector="embeddedSize || expanded ? false : pageSizes"
            :header-height="expanded || (fillPage && preferredSize === 20) ? 32 : undefined"
            :pagination-auto-page-size="expanded && preferredSize === 6"
            :get-row-id="p => p.data.id" :get-row-class="p => p.data.cls + (isPinned(p.data) ? ' row-pinned' : '')"
            :post-sort-rows="pinFirst" :suppress-cell-focus="true" :animate-rows="false"
            @grid-ready="api = $event.api" @first-data-rendered="showNew" @pagination-changed="paginationChanged" />
    </div>
</template>

<style>
.grid-expanded{display:flex;flex-direction:column;--ag-pagination-panel-height:32px}
.grid-expanded > :last-child{flex:1;min-height:0}
.expanded-size select{padding:.25rem;border:1px solid #c9d6ee;border-radius:6px;background:white;color:#12307a}
.desk-cell{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.35;min-width:0;width:100%;overflow-wrap:break-word;white-space:normal}
</style>
