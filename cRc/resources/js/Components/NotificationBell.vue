<script setup>
import PartialsNotificationItems from '../Components/NotificationItems.vue';
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({ model: { type: Object, required: true } });
const open = ref(false);
const root = ref();
const feed = ref();
const toast = ref();
let last, poll, hide, pending;

async function refresh() {
    if (document.hidden) return;
    pending?.abort();
    pending = new AbortController();
    const { signal } = pending;
    const url = new URL(props.model.feed);
    try {
        const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        if (signal.aborted) return;
        feed.value = data;
        const reminder = data.newest_unread_kind === 'reminder';
        if (data.newest_unread_id && last !== data.newest_unread_id &&
            (last !== undefined || (reminder && data.newest_unread_age <= 180))) {
            toast.value = data;
            clearTimeout(hide);
            hide = setTimeout(() => toast.value = null, reminder ? 15000 : 6000);
        }
        last = data.newest_unread_id;
        const count = data.unread > 99 ? '99+' : data.unread;
        document.title = (count ? '(' + count + ') ' : '') + document.title.replace(/^\(\d+\+?\)\s*/, '');
    } catch (error) {
        if (!signal.aborted) console.warn('Notifications unavailable', error);
    }
}

async function readAll() {
    await fetch(props.model.all, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    });
    refresh();
}

function dismiss(event) {
    if (event.key === 'Escape' || (event.type === 'click' && (!root.value.contains(event.target) || event.target.closest('.bell-panel a')))) {
        open.value = false;
    }
}

watch(() => props.model, () => {
    open.value = false;
    feed.value = null;
    refresh();
});
onMounted(() => {
    document.addEventListener('keydown', dismiss);
    document.addEventListener('click', dismiss);
    document.addEventListener('visibilitychange', refresh);
    poll = setInterval(refresh, 20000);
    refresh();
});
onBeforeUnmount(() => {
    clearTimeout(hide);
    clearInterval(poll);
    pending?.abort();
    document.removeEventListener('keydown', dismiss);
    document.removeEventListener('click', dismiss);
    document.removeEventListener('visibilitychange', refresh);
});
</script>

<template>
    <div ref="root" class="bell" data-bell :data-module="model.crmBell" :data-feed-url="model.feed" :data-read-url="model.all">
        <a class="bell-btn" :href="model.index" role="button" aria-label="Notifications" aria-haspopup="true" :aria-expanded="open" @click.prevent="open = !open; if (open) refresh()" data-bell-toggle>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <span class="bell-count" data-bell-count :hidden="feed ? !feed.unread : model.bellUnread">{{ feed ? (feed.unread > 99 ? '99+' : feed.unread) : model.bellUnread2 }}</span>
        </a>
        <div class="bell-panel" data-bell-panel :hidden="!open">
            <div class="bell-head">
                <strong>Notifications</strong>
                <button type="button" class="bell-link" data-bell-mark-read @click="readAll">Mark all as read</button>
            </div>
            <div class="bell-list" data-bell-list>
                <PartialsNotificationItems :model="feed?.items ?? model.notificationItems" />
            </div>
            <a class="bell-foot" :href="model.index2">See all {{ model.crmBell2 }} notifications</a>
            <a class="bell-foot" :href="model.crmBell3">See all {{ model.crmBell4 }} notifications</a>
        </div>
    </div>
    <a v-if="toast" class="bell-toast" :class="['mod-' + toast.newest_unread_module, { reminder: toast.newest_unread_kind === 'reminder' }]"
        :href="toast.newest_unread_url || model.index" role="status" aria-live="polite" @click="toast = null">
        {{ toast.newest_unread_text }}<small>Click to open</small>
    </a>
</template>
