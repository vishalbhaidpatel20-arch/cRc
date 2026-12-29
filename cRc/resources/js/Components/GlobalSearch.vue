<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
import Results from './Search/Results.vue';

const props = defineProps({ model: { type: Object, required: true } });
const box = ref();
const field = ref();
const preview = ref();
let timer, request;

function close() {
    request?.abort();
    clearTimeout(timer);
    preview.value = null;
}

function search() {
    close();
    const query = field.value.value.trim();
    if (query.length < 2) return;
    timer = setTimeout(async () => {
        const url = new URL(props.model.searchUrl);
        url.search = new URLSearchParams({ q: query, module: props.model.gsModule, preview: 1 });
        request = new AbortController();
        const { signal } = request;
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            if (response.ok && !signal.aborted) preview.value = await response.json();
        } catch (error) {
            if (!signal.aborted) console.warn('Search preview unavailable', error);
        }
    }, 300);
}

function outside(event) {
    if (!box.value.contains(event.target) || event.target.closest('a')) close();
}

function keys(event) {
    if (event.key === '/' && !event.target.closest('input,textarea,select,[contenteditable]')) {
        event.preventDefault();
        field.value.focus();
    }
    if (event.key === 'Escape') close();
    if (preview.value && box.value.contains(event.target) && ['ArrowUp', 'ArrowDown'].includes(event.key)) {
        event.preventDefault();
        const choices = [field.value, ...box.value.querySelectorAll('a')];
        const step = event.key === 'ArrowDown' ? 1 : -1;
        choices[(choices.indexOf(event.target) + step + choices.length) % choices.length].focus();
    }
}

watch(() => props.model, close);
onMounted(() => {
    document.addEventListener('keydown', keys);
    document.addEventListener('click', outside);
});
onBeforeUnmount(() => {
    close();
    document.removeEventListener('keydown', keys);
    document.removeEventListener('click', outside);
});
</script>

<template>
    <form ref="box" id="global-search" class="gsearch" :class="{ 'gs-open': preview }" method="GET" :action="model.searchUrl" role="search" data-sync autocomplete="off">
        <input type="hidden" name="module" :value="model.gsModule">
        <span class="gs-mod" :title="'Searching ' + (model.gsName ?? '')">{{ model.gsModule2 }}</span>
        <svg class="gs-glass" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input ref="field" @focus="search" @input="search" type="search" name="q" :value="model.search" :placeholder="'Search ' + (model.gsName2 ?? '') + '…'"
               :aria-label="'Search ' + (model.gsName3 ?? '')" :title="'Search ' + (model.gsName4 ?? '') + ' (press / to jump here)'" maxlength="100" data-gs-input>
        <div class="gs-drop" data-gs-drop :hidden="!preview"><Results v-if="preview" :model="preview" /></div>
    </form>
</template>
