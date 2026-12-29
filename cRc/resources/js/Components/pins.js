import { inject, onBeforeUnmount, provide, ref, shallowRef, watch } from 'vue';

const pinKey = Symbol('desk pins');
const limit = 3;
const names = {
    company: 'companies', contact: 'contacts', interaction: 'conversations', ticket: 'tickets',
    user: 'users', deleted: 'deleted agents', lead: 'leads', account: 'accounts',
    crm_contact: 'CRM contacts', deal: 'deals', campaign: 'campaigns', template: 'templates',
    module: 'modules', notification: 'notifications',
};

export function providePins(userId) {
    const pins = shallowRef({});
    const message = ref('');
    let timer;
    let key;

    watch(userId, id => {
        key = 'crc-pins-' + id;
        pins.value = {};
        message.value = '';
        if (import.meta.env.SSR) return;
        try {
            const saved = JSON.parse(localStorage.getItem(key));
            if (saved && typeof saved === 'object' && !Array.isArray(saved)) pins.value = saved;
        } catch { /* Storage may be unavailable. */ }
    }, { immediate: true });

    function notify(text) {
        message.value = text;
        clearTimeout(timer);
        timer = setTimeout(() => message.value = '', 3000);
    }
    onBeforeUnmount(() => clearTimeout(timer));

    function list(type) {
        return Array.isArray(pins.value[type]) ? pins.value[type] : [];
    }

    function has(type, id) {
        return list(type).includes(String(id));
    }

    function toggle(type, id) {
        const ids = list(type);
        const pinned = has(type, id);
        if (!pinned && ids.length >= limit) {
            notify(`You can pin up to ${limit} ${names[type] || 'items'}. Unpin one first.`);
            return;
        }
        const next = { ...pins.value, [type]: pinned ? ids.filter(item => item !== String(id)) : [...ids, String(id)] };
        try {
            localStorage.setItem(key, JSON.stringify(next));
        } catch {
            notify('This browser does not allow saving pins.');
            return;
        }
        pins.value = next;
        notify(pinned ? 'Unpinned.' : 'Pinned to the top.');
    }

    provide(pinKey, { pins, has, toggle });
    return message;
}

export function usePins() {
    return inject(pinKey);
}
