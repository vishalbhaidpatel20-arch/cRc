<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    model: { type: Object, required: true },
    module: { type: String, required: true },
    title: { type: String, required: true },
});
const panel = ref();
const selected = ref(props.module);
const items = ref([]);
const here = ref('');
const names = { support: 'Support Desk', crm: 'CRM Desk' };
const key = computed(() => 'crc-recent-' + props.model.user_id);
const visits = computed(() => items.value.filter(item =>
    item.url !== here.value && (item.module || 'support') === selected.value
).slice(0, 50));

function read() {
    try {
        const data = JSON.parse(sessionStorage.getItem(key.value));
        if (Array.isArray(data)) return data.filter(item =>
            typeof item?.url === 'string' && /^\/(?![\/\\])/.test(item.url)
            && new URL(item.url, location.origin).origin === location.origin
        );
    } catch { /* History is optional when storage is blocked. */ }
    return [];
}

function remember() {
    close();
    selected.value = props.module;
    const params = new URLSearchParams(location.search);
    params.delete('new');
    here.value = location.pathname + (params.size ? '?' + params : '');
    const status = params.get('status')?.replaceAll('_', ' ');
    const title = props.title + (status ? ' (' + status + ')' : '');
    const visit = { url: here.value, title, at: Date.now(), module: props.module };
    items.value = [visit, ...read().filter(item => item.url !== here.value)].slice(0, 51);
    try { sessionStorage.setItem(key.value, JSON.stringify(items.value)); } catch { /* Tab only. */ }
}

function clear() {
    items.value = [];
    try { sessionStorage.removeItem(key.value); } catch { /* No stored history. */ }
}

function when(at) {
    if (typeof at !== 'number') return '';
    const date = new Date(at);
    const options = { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', hour12: true };
    if (date.getFullYear() !== new Date().getFullYear()) options.year = 'numeric';
    return date.toLocaleString('en-IN', options);
}

let timer;
function open() {
    clearTimeout(timer);
    if (!panel.value?.showPopover || panel.value.matches(':popover-open')) return;
    selected.value = props.module;
    panel.value.showPopover();
}
function close() {
    clearTimeout(timer);
    if (panel.value?.hidePopover && panel.value.matches(':popover-open')) panel.value.hidePopover();
}
function enter(event) {
    if (event.pointerType !== 'mouse') return;
    clearTimeout(timer);
    timer = setTimeout(open, 120);
}
function leave(event) {
    if (event.pointerType !== 'mouse') return;
    clearTimeout(timer);
    timer = setTimeout(close, 350);
}

defineExpose({ enter, leave, open, close, clear });
onMounted(remember);
watch(() => props.model, remember, { flush: 'post' });
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div id="recent-panel" ref="panel" class="side-panel" popover :data-user="model.user_id"
        @pointerenter="enter" @pointerleave="leave">
        <div class="side-panel-head">
            <strong>Recent</strong>
            <span class="recent-tabs" role="group" aria-label="History of">
                <button v-for="(label, desk) in names" :key="desk" type="button" :data-recent-tab="desk"
                    :class="{ on: desk === selected }" :aria-pressed="desk === selected" @click="selected = desk">{{ label }}</button>
            </span>
        </div>
        <div class="recent-row">
            <a class="recent-item recent-home" :href="model.homeRoute" data-recent-home="support" :hidden="selected !== 'support'" @click="close">Dashboard</a>
            <a class="recent-item recent-home recent-home-crm" :href="model.crmDashboardUrl" data-recent-home="crm" :hidden="selected !== 'crm'" @click="close">CRM dashboard</a>
            <div class="recent-list" data-recent-list>
                <a v-for="item in visits" :key="item.url" class="recent-item" :href="item.url"
                    :title="[item.title, when(item.at)].filter(Boolean).join(' - ')" @click="close">
                    <span>{{ item.title }}</span><small v-if="item.at">{{ when(item.at) }}</small>
                </a>
            </div>
            <span v-if="!visits.length" class="muted" data-recent-empty>No other {{ names[selected] }} pages visited yet.</span>
        </div>
    </div>
</template>
