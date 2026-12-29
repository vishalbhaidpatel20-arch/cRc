<script setup>
import { defineAsyncComponent, onBeforeUnmount, onMounted, ref, watch, watchEffect } from 'vue';
import { useNavigation } from '../navigation';
import { providePins } from '../Components/pins';
import '../../css/desk.css';
import PartialsLogo from '../Components/Logo.vue';
import PartialsGlobalSearch from '../Components/GlobalSearch.vue';
import PartialsUserAvatar from '../Components/UserAvatar.vue';
import PartialsNotificationBell from '../Components/NotificationBell.vue';
import PartialsRecent from '../Components/Recent.vue';
import PartialsSidebar from '../Components/Sidebar.vue';
import PartialsBreadcrumbs from '../Components/Breadcrumbs.vue';

const props = defineProps({
    model: { type: Object, required: true },
    title: { type: String, required: true },
});
const ProfileDialog = defineAsyncComponent(() => import('../Components/ProfileDialog.vue'));
const profileOpen = ref(false);
const recent = ref();
const main = ref();
const header = ref();
const footer = ref();
const footerHidden = ref(false);
const maxHeight = ref();
const pinMessage = providePins(() => props.model.recent.user_id);

function openProfile(event) {
    if (!event.target.closest('[data-me-open]') || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    event.target.closest('[popover]')?.hidePopover();
    profileOpen.value = true;
}

function home(event) {
    recent.value.close();
    if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
        document.documentElement.dataset.module = 'support';
    }
}

if (!import.meta.env.SSR) watchEffect(() => {
    document.title = props.title + ' - cRc';
    document.documentElement.dataset.module = props.model.module;
});

// Measure the end of main independently of the footer so short pages never oscillate.
let observer, frame;
function fit() {
    frame = null;
    const bottom = main.value.getBoundingClientRect().bottom + window.scrollY;
    footerHidden.value = bottom + parseFloat(getComputedStyle(main.value).marginBottom) <= window.innerHeight + 1;
    const top = header.value.getBoundingClientRect().bottom;
    const end = footerHidden.value || !footer.value.offsetParent
        ? window.innerHeight : Math.min(window.innerHeight, footer.value.getBoundingClientRect().top);
    maxHeight.value = window.innerWidth > 860 ? Math.max(end - top, 120) + 'px' : undefined;
}

function queueFit() {
    frame ??= requestAnimationFrame(fit);
}

useNavigation();
watch(() => props.model, queueFit, { flush: 'post' });
onMounted(() => {
    observer = new ResizeObserver(queueFit);
    observer.observe(main.value);
    observer.observe(footer.value);
    window.addEventListener('scroll', queueFit, { passive: true });
    window.addEventListener('resize', queueFit);
    queueFit();
});

onBeforeUnmount(() => {
    observer.disconnect();
    cancelAnimationFrame(frame);
    window.removeEventListener('scroll', queueFit);
    window.removeEventListener('resize', queueFit);
});
</script>

<template>
    <ProfileDialog v-if="profileOpen" :url="model.accountUrl" @close="profileOpen = false" />
    <header ref="header" @click="openProfile">
        <nav>
            <a class="brand" :href="model.homeRoute" @click="home" @keydown.down.prevent="recent.open()"
                @pointerenter="recent.enter($event)" @pointerleave="recent.leave($event)">
                <PartialsLogo :model="model.logo" />
            </a>
            <PartialsGlobalSearch :model="model.globalSearch" />

            <button type="button" class="nav-toggle" popovertarget="nav-links" aria-label="Menu" title="Menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </button>
            <div id="nav-links" class="nav-links" popover data-sync>

            <div class="nav-account">
                <span><span id="menu-photo" data-sync><PartialsUserAvatar :model="model.userAvatar" /></span> <span id="menu-name" data-sync>{{ model.full_name }}</span><span class="badge">{{ model.role }}</span></span>
                <span id="menu-info" class="nav-info" data-sync>{{ model.email }}<br>{{ model.phone }}<br>{{ model.birthday }}</span>
                <a data-me-open="view" :href="model.accountShowUrl">My profile</a>
                <form method="POST" :action="model.logoutUrl" class="who" data-no-ajax @submit="recent.clear()">
                    <input type="hidden" name="_token" :value="model.csrf_token">
                    <button type="submit">Log out</button>
                </form>
            </div>
            </div>
        </nav>
        <div class="hright">

            <a :class="'bell-btn cal-btn ' + (model.inCrm ?? '')" :href="model.inCrm2" :title="model.inCrm3" :aria-label="model.inCrm4">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/></svg>
            </a>
            <PartialsNotificationBell :model="model.notificationBell" />

            <a :class="'bell-btn cal-btn ' + (model.setup ?? '')" :href="model.setupUrl" title="Setup" aria-label="Setup">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </a>

            <div class="user">
                <button type="button" class="user-btn" popovertarget="user-menu" title="Account menu">
                    <span id="who-photo" data-sync><PartialsUserAvatar :model="model.userAvatar2" /></span>
                    <span class="user-name" id="who-name" data-sync>{{ model.full_name2 }}</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div id="user-menu" class="user-menu" popover>
                    <div id="menu-card" data-sync>
                        <div class="um-head">
                            <PartialsUserAvatar :model="model.userAvatar3" />
                            <div><b>{{ model.full_name3 }}</b><span class="um-role">{{ model.isAdmin }}</span><span class="badge">{{ model.role2 }}</span></div>
                        </div>
                        <dl class="um-info">
                            <dt>Email</dt><dd>{{ model.email2 }}</dd>
                            <dt>Phone</dt><dd>{{ model.phone2 }}</dd>
                            <dt>Date of birth</dt><dd>{{ model.birthday2 }}</dd>
                        </dl>
                    </div>
                    <div class="um-links">

                        <a :href="model.accountShowUrl2" data-me-open="view"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>My profile</a>
                    </div>
                    <form method="POST" :action="model.logoutUrl2" class="um-out" data-no-ajax @submit="recent.clear()">
                        <input type="hidden" name="_token" :value="model.csrf_token2">
                        <button type="submit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <PartialsRecent ref="recent" :model="model.recent" :module="model.module" :title="title" />

    <div class="app-body">

        <PartialsSidebar :model="model.sidebar" :max-height="maxHeight" />

        <main ref="main"><PartialsBreadcrumbs :model="model.breadcrumbs" /><slot /></main>
    </div>

    <span id="module-theme" data-sync hidden>{{ model.crmTheme }}</span>
    <footer ref="footer" class="site" :hidden="footerHidden">
        <div class="f-row">
            <div class="f-brand">
                <PartialsLogo :model="model.logo2" />
                <div class="f-text">
                    <div class="f-tag">Every client, ticket and conversation in one place.</div>
                    <span class="f-copy">&copy; {{ model.y }} {{ model.company_name }}. All rights reserved.</span>
                </div>
            </div>
        </div>
    </footer>
    <div v-if="pinMessage" class="pin-toast" role="status">{{ pinMessage }}</div>
</template>
