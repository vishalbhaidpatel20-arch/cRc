import { nextTick, onBeforeUnmount, onMounted } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

let typing;

function follow(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const close = event.target.closest('[data-close]');
    if (close || event.target.matches('dialog.modal')) {
        event.target.closest('dialog')?.close();
        return;
    }

    const link = event.target.closest('a[href]');
    if (!link || link.target || link.matches('[download], [data-no-ajax], [href^="#"]')) return;
    if (link.dataset.callLog) {
        const call = document.getElementById(link.dataset.callLog);
        // Let the browser start the telephone call before offering to log it.
        setTimeout(() => {
            if (call?.isConnected && !call.open) call.showModal();
        }, 0);
        return;
    }
    if (link.dataset.editModal) {
        event.preventDefault();
        document.dispatchEvent(new CustomEvent('crm:edit-modal', {
            detail: { formType: link.dataset.editModal, url: link.href },
        }));
        return;
    }
    const dialog = document.getElementById(link.dataset.modal);
    if (dialog?.showModal) {
        event.preventDefault();
        dialog.showModal();
        return;
    }
    const url = new URL(link.href);
    if (url.origin !== location.origin) return;
    if (url.hash && url.pathname === location.pathname && url.search === location.search) return;
    if (/\/(db-backup|telescope|horizon)(\/|$)|\/setup\/import\/template\//.test(url.pathname)) return;
    event.preventDefault();
    router.visit(url.href);
}+

function submit(event) {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    const url = new URL(form.action || location.href);
    if (form.hasAttribute('data-no-ajax') || form.target || url.origin !== location.origin) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    clearTimeout(typing);
    const data = new FormData(form, event.submitter);

    if (form.method === 'get') {
        url.search = new URLSearchParams(data).toString();
        const field = form.matches('.filters') && document.activeElement;
        const name = field?.name;
        const position = field?.selectionStart;
        router.visit(url.href, {
            replace: Boolean(field && field.type !== 'date'),
            preserveScroll: Boolean(field),
            onSuccess: () => nextTick(() => {
                if (!name) return;
                const fresh = document.querySelector('form.filters [name="' + CSS.escape(name) + '"]');
                fresh?.focus({ preventScroll: true });
                if (fresh && position != null) fresh.setSelectionRange(position, position);
            }),
        });
        return;
    }

    form.dataset.busy = '1';
    const button = event.submitter;
    if (button) button.disabled = true;
    // Preserve multipart files, repeated names, nested mappings and Laravel method spoofing.
    const request = useForm({});
    request.transform(() => data).post(url.href, {
        preserveState: false,
        preserveScroll: true,
        onFinish: () => {
            delete form.dataset.busy;
            if (button) button.disabled = false;
        },
    });
}

export function useNavigation() {
    let listeners, offStart, offNavigate;
    onMounted(() => {
        listeners = new AbortController();
        const { signal } = listeners;
        document.addEventListener('click', follow, { signal });
        document.addEventListener('submit', submit, { signal });
        document.addEventListener('input', ({ target }) => {
            if (!target.matches('form.filters input:not([type=date],[type=radio],[type=checkbox])')) return;
            clearTimeout(typing);
            typing = setTimeout(() => target.isConnected && target.form.requestSubmit(), 300);
        }, { signal });
        document.addEventListener('change', ({ target }) => {
            if (target.matches('form.filters :is(select,input[type=date],input[type=checkbox],input[type=radio])')) {
                target.form.requestSubmit();
            }
        }, { signal });
        offStart = router.on('start', () => clearTimeout(typing));
        offNavigate = router.on('navigate', () => nextTick(pageReady));
        pageReady();
    });
    onBeforeUnmount(() => {
        clearTimeout(typing);
        listeners.abort();
        offStart();
        offNavigate();
    });
}

function pageReady() {
    const now = new Date();
    const greeting = now.getHours() < 12 ? 'Good morning' : now.getHours() < 17 ? 'Good afternoon' : 'Good evening';
    const label = document.querySelector('[data-greeting]');
    if (label) label.textContent = greeting + ' · ' + now.toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
    document.querySelectorAll('dialog[data-open]:not([open])').forEach(modal => modal.showModal());
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (zone) {
        document.cookie = 'crc_tz=' + encodeURIComponent(zone) + ';path=/;max-age=31536000;SameSite=Lax';
        document.querySelectorAll('input[data-tz]').forEach(input => input.value = zone);
        const drawn = document.querySelector('[data-server-tz]')?.dataset.serverTz;
        if (drawn && drawn !== zone && !sessionStorage.getItem('crcTzReload')) {
            sessionStorage.setItem('crcTzReload', '1');
            location.reload();
        } else if (drawn === zone) {
            sessionStorage.removeItem('crcTzReload');
        }
    }
}
