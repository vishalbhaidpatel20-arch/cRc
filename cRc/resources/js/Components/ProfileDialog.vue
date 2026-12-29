<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { router } from '@inertiajs/vue3';
import Account from '../pages/Account/Show.vue';

const props = defineProps({ url: { type: String, required: true } });
defineEmits(['close']);
const dialog = ref();
const model = shallowRef();
const busy = ref(false);
const error = ref(false);
const abort = new AbortController();

async function load(form) {
    if (busy.value) return;
    busy.value = true;
    error.value = false;
    try {
        const response = await fetch(form?.action || props.url, {
            method: form ? 'POST' : 'GET',
            body: form ? new FormData(form) : undefined,
            headers: { 'X-Desk-Profile': '1' },
            referrer: props.url,
            cache: 'no-store',
            signal: abort.signal,
        });
        if (!response.ok) throw new Error('Profile request failed');
        model.value = await response.json();
        if (form && model.value.flash.showStatus) router.reload();
    } catch {
        error.value = true;
    } finally {
        busy.value = false;
    }
}

onMounted(() => {
    dialog.value.showModal();
    load();
});
onBeforeUnmount(() => abort.abort());
</script>

<template>
    <dialog id="me-modal" ref="dialog" class="modal" aria-label="My profile"
        @close="$emit('close')" @click.self="dialog.close()" @submit.prevent.stop="load($event.target)">
        <button class="modal-x me-x" type="button" aria-label="Close" @click="dialog.close()">×</button>
        <div data-me-view @click="event => event.target.closest('a') && dialog.close()">
            <p v-if="error" role="alert">Unable to load profile. <a :href="url">Open my account</a></p>
            <p v-if="busy" role="status">Loading…</p>
            <Account v-else-if="model" :model="model" popup />
        </div>
    </dialog>
</template>
