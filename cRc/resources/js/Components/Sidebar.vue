<script setup>
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import PartialsCrmLogo from './CrmLogo.vue';

const props = defineProps({ model: { type: Object, required: true }, maxHeight: String });
const menu = ref();
const drawer = ref(false);
const folded = ref(false);
const justFolded = ref(false);
const hot = ref(false);
const wide = ref(false);
const closed = ref([]);
const search = ref('');
const query = computed(() => search.value.trim().toLowerCase());
const foldLabel = computed(() => folded.value ? 'Show names' : 'Show logos only');
const narrow = import.meta.env.SSR ? null : window.matchMedia('(max-width: 860px)');
let pending, coolTimer, swipe;

function matches(text) {
    return text.toLowerCase().includes(query.value);
}

const supportMatch = computed(() => matches('Support Desk dashboard'));
const crmMatch = computed(() => matches('CRM Desk dashboard'));
const supportPages = computed(() => (props.model.supportPagesRows || []).filter(page =>
    supportMatch.value || matches(page.label)));
const crmPages = computed(() => (props.model.crmPages || []).filter(page =>
    crmMatch.value || matches(page.showUrl ? page.label3 : page.label5 + ' is coming soon')));
const showSupport = computed(() => props.model.showSupportModule && (supportMatch.value || supportPages.value.length > 0));
const showCrm = computed(() => props.model.showCrmModule && (crmMatch.value || crmPages.value.length > 0));

function goToMatch() {
    const links = menu.value.querySelectorAll('.side-fly > a');
    const first = Array.from(links).find(link => link.offsetParent !== null) || menu.value.querySelector('.side-entry');
    if (!first) return;
    search.value = '';
    if (first.dataset.fly) visit(first.dataset.fly, first.href);
    else first.click();
}

function setOpen(desk, open) {
    closed.value = closed.value.filter(item => item !== desk);
    if (!open) closed.value.push(desk);
    try { sessionStorage.setItem('crc-fly-closed', JSON.stringify(closed.value)); } catch { /* Tab only. */ }
}

function closeDrawer() {
    drawer.value = false;
}

function visit(desk, url) {
    setOpen(desk, true);
    closeDrawer();
    document.documentElement.dataset.module = desk;
    router.visit(url);
}

function modified(event) {
    return event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;
}

function chooseDesk(event) {
    if (modified(event)) return;
    event.preventDefault();
    const { href, dataset: { fly: desk } } = event.currentTarget;
    clearTimeout(pending?.timer);
    if (pending?.desk === desk) {
        pending = null;
        setOpen(desk, closed.value.includes(desk));
        return;
    }
    // Wait briefly so a second click can fold the group without navigating.
    pending = { desk, timer: setTimeout(() => {
        pending = null;
        visit(desk, href);
    }, 280) };
}

function choosePage(event, desk) {
    if (modified(event) || !event.target.closest('a')) return;
    clearTimeout(pending?.timer);
    pending = null;
    closeDrawer();
    document.documentElement.dataset.module = desk;
}

function fold(event) {
    folded.value = !folded.value;
    justFolded.value = folded.value;
    if (folded.value) event.currentTarget.blur();
    try {
        if (folded.value) localStorage.setItem('crc-side-collapsed', '1');
        else localStorage.removeItem('crc-side-collapsed');
    } catch { /* Keep the current state in memory. */ }
}

function expand(event) {
    if (event.pointerType === 'touch' || event.target.closest('.side-fold')) return;
    if (event.type === 'focusin' && !event.target.matches(':focus-visible')) return;
    clearTimeout(coolTimer);
    hot.value = wide.value = true;
}

function shrink(event) {
    if (event.pointerType === 'touch') return;
    if (event.type === 'focusout' && (menu.value.contains(event.relatedTarget) || menu.value.matches(':hover'))) return;
    if (event.type === 'pointerleave' && menu.value.querySelector(':focus-visible')) return;
    justFolded.value = hot.value = false;
    clearTimeout(coolTimer);
    coolTimer = setTimeout(() => wide.value = false, 300);
}

function scrollMenu(event) {
    if (narrow.matches || event.ctrlKey) return;
    event.preventDefault();
    const step = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? menu.value.clientHeight : 1;
    menu.value.scrollTop += event.deltaY * step;
}

function startSwipe(event) {
    const point = event.touches[0];
    swipe = narrow.matches && event.touches.length === 1 && (drawer.value || point.clientX < 24)
        ? { x: point.clientX, y: point.clientY } : null;
}

function endSwipe(event) {
    const point = event.changedTouches[0];
    if (swipe && point && Math.abs(point.clientY - swipe.y) < 60) {
        const distance = point.clientX - swipe.x;
        if (Math.abs(distance) > 60) drawer.value = distance > 0;
    }
    swipe = null;
}

function escape(event) {
    if (event.key === 'Escape') closeDrawer();
}

watch(drawer, open => document.documentElement.classList.toggle('side-drawer-open', open));
watch(folded, value => document.documentElement.classList.toggle('side-collapsed', value), { flush: 'sync' });
watch(() => props.model, () => {
    clearTimeout(pending?.timer);
    pending = null;
    closeDrawer();
});

onMounted(() => {
    try { folded.value = localStorage.getItem('crc-side-collapsed') === '1'; } catch { /* Open by default. */ }
    try {
        const saved = JSON.parse(sessionStorage.getItem('crc-fly-closed'));
        if (Array.isArray(saved)) closed.value = saved;
    } catch { /* Both groups start open. */ }
    narrow.addEventListener('change', closeDrawer);
    document.addEventListener('touchstart', startSwipe, { passive: true });
    document.addEventListener('touchend', endSwipe, { passive: true });
    document.addEventListener('keydown', escape);
});

onBeforeUnmount(() => {
    clearTimeout(coolTimer);
    clearTimeout(pending?.timer);
    narrow.removeEventListener('change', closeDrawer);
    document.removeEventListener('touchstart', startSwipe);
    document.removeEventListener('touchend', endSwipe);
    document.removeEventListener('keydown', escape);
    document.documentElement.classList.remove('side-drawer-open', 'side-collapsed');
});
</script>

<template>
    <div class="side-scrim" data-side-close aria-hidden="true" @click="closeDrawer"></div>

    <button type="button" class="side-open" aria-controls="side-menu" :aria-expanded="drawer" :aria-label="drawer ? 'Close the modules menu' : 'Open the modules menu'" title="Modules" @click="drawer = !drawer">
        <svg class="so-menu" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        <svg class="so-close" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12"/><path d="M18 6L6 18"/></svg>
    </button>
    <aside id="side-menu" ref="menu" class="side-menu" aria-label="Modules" data-sync
        :style="{ maxHeight }" @wheel="scrollMenu" @pointerover="expand" @pointerleave="shrink"
        @focusin="expand" @focusout="shrink"
        :class="{ 'side-hot': hot, 'side-wide': wide, 'just-folded': justFolded, 'side-searching': query }">
        <div class="side-top">

            <label class="side-find" title="Search modules and their pages">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" placeholder="Search modules" aria-label="Search modules" autocomplete="off" data-side-find
                    v-model="search" @keydown.esc.stop.prevent="search = ''" @keydown.enter.prevent="goToMatch">
            </label>

            <button type="button" class="side-fold" data-side-fold :aria-label="foldLabel" :title="foldLabel" :aria-expanded="!folded" @click="fold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
            </button>
        </div>

        <div class="side-section side-modules-sec">
            <div class="side-sec-title">Modules</div>
            <div class="side-list">
                <template v-if="showSupport">
                <div :class="['side-item', { open: !closed.includes('support') }]" data-item="support">
                    <a :href="model.homeRoute" :class="model.classes" data-fly="support" :aria-expanded="Boolean(query) || !closed.includes('support')" @click="chooseDesk" title="Support Desk dashboard" :aria-current="model.dashboard">

                        <span class="module-logo sup-logo" style="background:linear-gradient(135deg,#5B4BDB,#2f80ed)">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <g class="sup-head"><path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2z"/><path d="M3 15a2 2 0 0 0 2 2h1v-6H5a2 2 0 0 0-2 2z"/><path class="sup-mic" d="M18 17v1a3 3 0 0 1-3 3h-3"/></g>
                                <circle class="sup-dot" cx="12" cy="21" r="1.3" fill="#FFB84D" stroke="none"/>
                            </svg>
                            <i class="sup-wave sup-wave-1" aria-hidden="true"></i><i class="sup-wave sup-wave-2" aria-hidden="true"></i>
                        </span>
                        <span class="side-label">Support Desk</span>
                    </a>
                    <div class="side-fly" data-fly-for="support" @click="choosePage($event, 'support')">

                        <a v-if="supportMatch" class="side-row side-dash" :href="model.homeRoute2" title="Support dashboard"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg></span><span class="side-label">Dashboard</span></a>
                        <div class="side-fly-head">Pages</div>
                        <template v-for="item1 in supportPages" :key="item1.url">
                            <a :class="item1.classes" :aria-current="item1.on" :href="item1.url" :title="item1.label" :style="'--c:' + (item1.c ?? '') + ';--bg:' + (item1.bg ?? '')"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon"></svg></span><span class="side-label">{{ item1.label2 }}</span></a>
                        </template>
                    </div>
                </div>
                </template>
                <template v-if="showCrm">
                <div :class="['side-item', { open: !closed.includes('crm') }]" data-item="crm">
                    <a :href="model.crmDashboardUrl" :class="model.classes2" data-fly="crm" :aria-expanded="Boolean(query) || !closed.includes('crm')" @click="chooseDesk" title="CRM Desk dashboard" :aria-current="model.crmActive">
                        <PartialsCrmLogo :model="model.crmLogo" />
                        <span class="side-label">CRM Desk</span>
                    </a>
                    <div class="side-fly" data-fly-for="crm" @click="choosePage($event, 'crm')">
                        <a v-if="crmMatch" class="side-row side-dash" :href="model.crmDashboardUrl2" title="CRM dashboard"><span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg></span><span class="side-label">Dashboard</span></a>
                        <div class="side-fly-head">Pages</div>
                        <template v-for="item1 in crmPages" :key="item1.url2 || item1.label5">
                            <template v-if="item1.showUrl">
                                <a :class="item1.classes2" :href="item1.url2" :style="'--c:' + (item1.c2 ?? '') + ';--bg:' + (item1.bg2 ?? '')" :title="item1.label3" :aria-current="item1.on2">
                                    <span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon2"></svg></span>
                                    <span class="side-label">{{ item1.label4 }}</span>
                                </a>
                            </template><template v-else>
                            <span class="side-link side-soon" :style="'--c:' + (item1.c3 ?? '') + ';--bg:' + (item1.bg3 ?? '')" :title="(item1.label5 ?? '') + ' is coming soon'">
                                <span class="side-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon3"></svg></span>
                                <span class="side-label">{{ item1.label6 }}</span>
                            </span>
                            </template>
                        </template>
                    </div>
                </div>
                </template>
            </div>
        </div>
        <p class="side-none" data-side-none :hidden="showSupport || showCrm">No modules found</p>
    </aside>
</template>
