// The Laravel test provides the document and real X-Inertia responses. Only test assets are served.
import { execFile } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { promisify } from 'node:util';

const fixtures = JSON.parse(readFileSync(0, 'utf8'));
const profile = mkdtempSync(join(tmpdir(), 'crc-vue-'));
let result;
const requests = [];

async function verify() {
    const find = selector => document.querySelector(selector);
    async function wait(selector) {
        for (let i = 0; i < 250; i++) {
            const element = find(selector);
            if (element) return element;
            await new Promise(resolve => setTimeout(resolve, 20));
        }
        const grid = find('.grid-host') || find('table');
        throw new Error('Missing ' + selector + ' on ' + location.pathname + ' ' + grid?.innerText.slice(0, 240));
    }
    const sidebar = await wait('#side-menu');
    await wait('.grid-host .desk-cell a[href*="/companies/"]');
    if (!document.body.innerText.includes('Browser Fixture')) throw new Error('Missing company cell');
    if (document.querySelector('script[src*="/js/"]')) throw new Error('Standalone script loaded');
    const support = find('[data-fly="support"]');
    if (innerWidth <= 860) {
        const toggle = find('button.side-open');
        toggle.click();
        await wait('html.side-drawer-open .side-open[aria-expanded=true]');
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        await wait('html:not(.side-drawer-open) .side-open[aria-expanded=false]');
        toggle.click();
        await wait('html.side-drawer-open');
        find('[data-side-close]').click();
        await wait('html:not(.side-drawer-open)');
        find('#side-menu a[href$="/crm/leads"]').click();
        (await wait('.grid-host a[href*="/crm/leads/"]')).click();
        await wait('.lead-information');
        if (document.documentElement.scrollWidth > innerWidth + 1) throw new Error('Lead record overflows the phone screen');
        find('#lead-timeline-tab').click();
        await wait('#lead-timeline-tab[aria-selected=true]');
        return 'PASS';
    }
    if (!parseFloat(sidebar.style.maxHeight)) throw new Error('Sidebar does not fit above the footer');
    const fold = find('[data-side-fold]');
    fold.click();
    await wait('html.side-collapsed .side-fold[aria-expanded=false]');
    if (localStorage.getItem('crc-side-collapsed') !== '1') throw new Error('Fold preference missing');
    sidebar.dispatchEvent(new PointerEvent('pointerleave', { pointerType: 'mouse' }));
    fold.dispatchEvent(new PointerEvent('pointerover', { bubbles: true, pointerType: 'mouse' }));
    await Promise.resolve();
    if (sidebar.classList.contains('side-hot')) throw new Error('The fold button expanded the rail');
    support.dispatchEvent(new PointerEvent('pointerover', { bubbles: true, pointerType: 'mouse' }));
    await wait('#side-menu.side-hot');
    fold.click();
    await wait('html:not(.side-collapsed)');
    support.click();
    support.click();
    await wait('[data-fly="support"][aria-expanded=false]');
    if (!JSON.parse(sessionStorage.getItem('crc-fly-closed')).includes('support')) throw new Error('Module setting missing');
    support.click();
    support.click();
    await wait('[data-fly="support"][aria-expanded=true]');
    const search = find('[data-side-find]');
    search.value = 'unmatched xyz';
    search.dispatchEvent(new Event('input'));
    await wait('[data-side-none]:not([hidden])');
    search.value = 'leads';
    search.dispatchEvent(new Event('input'));
    await wait('.side-searching a[href$="/crm/leads"]');
    if (find('[data-item="support"]')) throw new Error('Unmatched desk still shown');
    search.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    await wait('#side-menu:not(.side-searching) [data-item="support"]');
    const pin = '.grid-host [data-pin="company"]';
    (await wait(pin)).click();
    await wait('.grid-host .row-pinned [data-pin="company"][aria-pressed=true]');
    const user = find('#recent-panel').dataset.user;
    if (!JSON.parse(localStorage.getItem('crc-pins-' + user)).company.includes(find(pin).dataset.id)) {
        throw new Error('Pin preference missing');
    }
    find(pin).click();
    await wait(pin + '[aria-pressed=false]');
    const header = '.ag-header-cell[col-id="c1"]';
    find(header + ' .ag-header-cell-label').click();
    await wait(header + '[aria-sort="ascending"]');
    find(header + ' .ag-header-cell-label').click();
    await wait(header + '[aria-sort="descending"]');
    const first = await wait('.ag-row[row-index="0"] [col-id="c1"] a');
    if (first.textContent !== 'Paging Fixture 6') throw new Error('Company sort failed');
    find('.ag-paging-button[aria-label="Next Page"]').click();
    const last = await wait('.ag-row[row-index="6"] [col-id="c1"] a');
    if (last.textContent !== 'Browser Fixture') throw new Error('Wrong company on page two');
    const sizePicker = find('.ag-paging-page-size .ag-picker-field-wrapper');
    sizePicker.scrollIntoView({ block: 'center', behavior: 'instant' });
    const scrollBefore = window.scrollY;
    async function chooseSize(size) {
        sizePicker.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
        await wait('.ag-list-item');
        const option = [...document.querySelectorAll('.ag-list-item')].find(item => item.textContent.trim() === size);
        option.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    }
    await chooseSize('10');
    await wait('.ag-row[row-index="10"]');
    if (!find(header + '[aria-sort="descending"]')) throw new Error('Changing page size cleared the sort');
    if (window.scrollY !== scrollBefore) throw new Error('Changing page size scrolled the page');
    // Leave the same space below the filters as a zoomed desktop with status cards.
    const grid = find('.grid-host');
    const card = grid.closest('.card');
    const topOnPage = grid.getBoundingClientRect().top + scrollY;
    card.style.paddingTop = Math.max(0, parseFloat(getComputedStyle(card).paddingTop) + innerHeight - 465 - topOnPage) + 'px';
    window.scrollTo({ top: 0, behavior: 'instant' });
    window.dispatchEvent(new Event('resize'));
    find('.ag-paging-button[aria-label="Previous Page"]').click();
    const tenthRow = await wait('.ag-row[row-index="9"]');
    const pager = find('.ag-paging-panel');
    if (tenthRow.getBoundingClientRect().bottom > pager.getBoundingClientRect().top + 1) throw new Error('Ten rows require vertical scrolling');
    for (let i = 0; i < 100 && pager.getBoundingClientRect().bottom > innerHeight; i++) {
        await new Promise(resolve => setTimeout(resolve, 20));
    }
    if (pager.getBoundingClientRect().bottom > innerHeight) throw new Error('Ten-row pager below screen: grid top ' + grid.getBoundingClientRect().top + ', row ' + tenthRow.offsetHeight + ', pager bottom ' + pager.getBoundingClientRect().bottom + ', viewport ' + innerHeight);
    const compactHeight = tenthRow.offsetHeight;
    if (compactHeight >= 56) throw new Error('Ten-row pages should use compact rows');
    await chooseSize('20');
    const eleventhRow = await wait('.ag-row[row-index="10"]');
    if (eleventhRow.offsetHeight !== compactHeight) throw new Error('Twenty-row pages changed row density');
    const viewport = await wait('.ag-grid-viewport.ag-layout-normal');
    for (let i = 0; i < 100 && viewport.scrollHeight <= viewport.clientHeight; i++) {
        await new Promise(resolve => setTimeout(resolve, 20));
    }
    viewport.scrollTop = viewport.scrollHeight;
    if (!viewport.scrollTop) throw new Error('Cannot scroll to additional rows on a twenty-row page');
    if (pager.getBoundingClientRect().bottom > innerHeight) throw new Error('Twenty-row pager is below the screen');
    card.style.paddingTop = '';
    find('#new-company-link').click();
    const name = await wait('#company-modal[open] input[name="name"]');
    name.value = 'Browser Save';
    const form = name.form;
    form.noValidate = true;
    form.requestSubmit();
    await wait('main .flash');
    if (document.querySelector('#company-modal[open]')) throw new Error('Form remained open after save');
    find('#side-menu a[href$="/admin/progress"]').click();
    const free = await wait('[data-pg-filter="free"]');
    free.click();
    await wait('[data-pg-filter="free"][aria-pressed=true]');
    if (!find('[data-pg-group="free"]:not([hidden])')) throw new Error('Missing filtered group');
    free.click();
    await wait('[data-pg-filter="free"][aria-pressed=false]');
    const earlier = find('.pg-nav a[title="Earlier"]');
    const date = new URL(earlier.href).searchParams.get('date');
    earlier.click();
    await wait('.pg-nav input[type=date][value="' + date + '"]');
    find('[data-pg-filter="free"]').click();
    await wait('[data-pg-filter="free"][aria-pressed=true]');
    find('#side-menu a[href$="/crm/leads"]').click();
    await wait('html[data-module=crm] main .crm-cards');
    if (sidebar !== find('#side-menu')) throw new Error('The shared layout was replaced');
    find('header .brand').dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown' }));
    await wait('#recent-panel:popover-open [data-recent-tab="crm"][aria-pressed=true]');
    if (find('[data-recent-list] a[href="/companies"]')) throw new Error('Wrong desk history');
    find('[data-recent-tab="support"]').click();
    await wait('[data-recent-list] a[href="/companies"]');
    find('#recent-panel').hidePopover();
    history.back();
    await wait('html[data-module=support] main .pg-summary');
    find('#side-menu a[href$="/tickets"]').click();
    const expand = await wait('button[aria-label="Expand ticket table"]');
    const twelfthTicket = await wait('.ticket-list .ag-row[row-index="11"]');
    const normalPager = find('.ticket-list .ag-paging-panel');
    if (twelfthTicket.getBoundingClientRect().bottom > normalPager.getBoundingClientRect().top + 1)
        throw new Error('The normal twenty-ticket page still limits the visible area to ten rows');
    const titleBounds = find('.ticket-heading h2').getBoundingClientRect();
    const searchBounds = find('#ticket-filters input[name=q]').getBoundingClientRect();
    if (titleBounds.bottom < searchBounds.top || titleBounds.top > searchBounds.bottom)
        throw new Error('The ticket title and filters take separate rows on desktop');
    expand.click();
    const size = await wait('.expanded-size select');
    if (find('[data-region="status-cards"]')) throw new Error('Expanded tickets still show status cards');
    if (size.value !== '20') throw new Error('Expanding discarded the saved twenty-row size');
    size.value = '10';
    size.dispatchEvent(new Event('change'));
    const tenthTicket = await wait('.grid-expanded .ag-row[row-index="9"]');
    const ticketViewport = find('.grid-expanded .ag-grid-viewport');
    const spaceBelowTickets = () => ticketViewport.getBoundingClientRect().bottom - tenthTicket.getBoundingClientRect().bottom;
    for (let i = 0; i < 100 && Math.abs(spaceBelowTickets()) > 10; i++) {
        await new Promise(resolve => setTimeout(resolve, 20));
    }
    if (spaceBelowTickets() < -1 || spaceBelowTickets() > 10) throw new Error('Ten tickets do not fill the available row area: ' + spaceBelowTickets());
    const bottomGap = innerHeight - find('.grid-expanded .ag-paging-panel').getBoundingClientRect().bottom;
    if (bottomGap < 0 || bottomGap > 24) throw new Error('Expanded ten-row pager leaves a gap of ' + bottomGap);
    find('.ag-paging-button[aria-label="Next Page"]').click();
    await wait('.grid-expanded .ag-row[row-index="10"]');
    if (find('.ag-row[row-index="9"]')) throw new Error('Ten-row pages did not advance by ten tickets');
    find('.ag-paging-button[aria-label="Previous Page"]').click();
    expand.click();
    await wait('[data-region="status-cards"]');
    expand.click();
    const restoredSize = await wait('.expanded-size select');
    if (restoredSize.value !== '10') throw new Error('Reopening expanded tickets discarded the ten-row size');
    restoredSize.value = '6';
    restoredSize.dispatchEvent(new Event('change'));
    await wait('.ag-row[row-index="6"]');
    await wait('.grid-expanded.grid-compact');
    const ticketPager = await wait('.grid-expanded .ag-paging-panel');
    if (ticketPager.getBoundingClientRect().bottom > innerHeight) throw new Error('Expanded ticket pager is below the screen');
    await wait('.grid-expanded .ag-row[row-index="14"]');
    const body = find('.grid-expanded .ag-grid-viewport').getBoundingClientRect();
    const completeRows = [...document.querySelectorAll('.grid-expanded .ag-row[row-index]')].filter(row => {
        const bounds = row.getBoundingClientRect();
        return bounds.top >= body.top - 1 && bounds.bottom <= body.bottom + 1;
    });
    if (completeRows.length < 15) throw new Error('Only ' + completeRows.length + ' complete ticket rows fit');
    const filterToggle = find('[aria-controls="ticket-filters"]');
    filterToggle.click();
    await wait('[aria-controls="ticket-filters"][aria-expanded=true]');
    if (!find('#ticket-filters input[name=q]').offsetHeight) throw new Error('Ticket search is hidden');
    filterToggle.click();
    expand.click();
    await wait('[data-region="status-cards"]');
    await wait('.ag-paging-page-size .ag-picker-field-wrapper');
    find('.ag-paging-button[aria-label="Next Page"]').click();
    await wait('.ag-row[row-index="6"]');
    if (find('.ag-row[row-index="0"]')) throw new Error('Ticket page size was not restored');
    for (const slug of ['leads', 'tasks', 'meetings', 'calls']) {
        find('#side-menu a[href$="/crm/' + slug + '"]').click();
        for (let i = 0; i < 250 && location.pathname !== '/crm/' + slug; i++) {
            await new Promise(resolve => setTimeout(resolve, 20));
        }
        const toggle = await wait('button[aria-label="Expand main section"]');
        toggle.click();
        await wait('button[aria-label="Expand main section"][aria-pressed=true]');
        if (find('[data-region="status-cards"]')) throw new Error(slug + ' status cards remain expanded');
        if (find('form.filters').offsetHeight) throw new Error(slug + ' filters still take up space');
        toggle.click();
        await wait('[data-region="status-cards"]');
    }
    find('#side-menu a[href$="/crm/leads"]').click();
    await wait('#new-lead-link');
    const leadLink = await wait('.grid-host a[href*="/crm/leads/"]');
    leadLink.click();
    await wait('.lead-information');
    const detailToggle = await wait('button[aria-label="Expand main section"]');
    find('#lead-timeline-tab').click();
    await wait('#lead-timeline-tab[aria-selected=true]');
    if (!find('#lead-timeline').offsetHeight) throw new Error('Lead timeline did not open');
    find('#lead-overview-tab').click();
    await wait('#lead-overview-tab[aria-selected=true]');
    detailToggle.click();
    await wait('.status-section-expanded');
    if (find('[data-region="status-cards"]')) throw new Error('Lead detail status cards remain visible');
    detailToggle.click();
    await wait('[data-region="status-cards"]');
    const logout = find('.um-out');
    logout.addEventListener('submit', event => event.preventDefault(), { once: true });
    logout.requestSubmit();
    if (sessionStorage.getItem('crc-recent-' + user)) throw new Error('Recent history was kept after logout');
    return 'PASS';
}

const server = createServer((req, res) => {
    const { pathname } = new URL(req.url, 'http://localhost');
    const origin = 'http://127.0.0.1:' + server.address().port;
    if (pathname === '/result') {
        const message = new URL(req.url, origin).searchParams.get('value');
        if (!result) result = message;
        res.end();
        return;
    }
    requests.push(pathname);
    if (/^\/build\/assets\/[\w.-]+\.(css|js)$/.test(pathname) && existsSync('public' + pathname)) {
        res.setHeader('Content-Type', pathname.endsWith('.js') ? 'text/javascript' : 'text/css');
        res.end(readFileSync('public' + pathname));
        return;
    }
    if (pathname === '/notifications/feed' || pathname === '/crm/notifications/feed') {
        res.end(JSON.stringify({ unread: 0, items: { itemsRows: [] } }));
        return;
    }
    if (req.headers['x-inertia'] && fixtures[pathname]) {
        res.setHeader('X-Inertia', 'true');
        res.setHeader('Content-Type', 'application/json');
        const page = structuredClone(fixtures[req.url] ?? fixtures[pathname]);
        if (req.method === 'POST') {
            let body = '';
            req.on('data', chunk => body += chunk);
            req.on('end', () => {
                if (!body.includes('Browser Save') || !body.includes('_token')) result = 'Missing submitted form fields';
                page.props.model.flash = { showStatus: true, status: 'Saved' };
                res.end(JSON.stringify(page).replaceAll(fixtures.origin, origin));
            });
            return;
        }
        res.end(JSON.stringify(page).replaceAll(fixtures.origin, origin));
        return;
    }
    if (pathname === '/companies') {
        const script = '<script>const report = value => fetch("/result?value="+encodeURIComponent(value));' +
            'window.onerror = message => report(message); window.onunhandledrejection = e => report(String(e.reason));' +
            'window.onload = () => (' + verify + ')().then(report, error => report(error.message));</script>';
        res.setHeader('Content-Type', 'text/html; charset=utf-8');
        res.end(fixtures.html.replaceAll(fixtures.origin, origin)
            .replaceAll(fixtures.origin.replaceAll('/', '\\/'), origin)
            .replace('<head>', '<head>' + script));
        return;
    }
    res.writeHead(404).end();
});

await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
try {
    for (const size of ['1366,900', '360,800']) {
        result = undefined;
        await promisify(execFile)(process.argv[2], [
            '--headless', '--disable-gpu', '--no-first-run', '--user-data-dir=' + profile,
            '--window-size=' + size, '--virtual-time-budget=18000', '--dump-dom',
            'http://127.0.0.1:' + server.address().port + '/companies',
        ], { timeout: 30000, maxBuffer: 2000000 });
        if (result !== 'PASS') throw new Error(size + ' ' + (result || 'No result') + ' requests ' + requests.slice(-12));
    }
} finally {
    server.close();
    rmSync(profile, { recursive: true, force: true, maxRetries: 3 });
}
