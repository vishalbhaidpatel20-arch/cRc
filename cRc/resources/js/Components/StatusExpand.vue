<script setup>
defineProps({ expanded: Boolean, filters: Boolean, filtersOpen: Boolean });
defineEmits(['toggle', 'toggleFilters']);
</script>

<template>
    <div class="status-expand-controls">
        <span id="status-page-size"></span>
        <button v-if="expanded && filters" type="button" class="status-expand-button"
            :aria-expanded="filtersOpen" @click="$emit('toggleFilters')">Search / filters</button>
        <button type="button" class="status-expand-button" aria-label="Expand main section"
            :aria-pressed="expanded" :title="expanded ? 'Restore page view' : 'Expand main section'" @click="$emit('toggle')">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path :d="expanded ? 'M21 9h-6V3m0 6 6-6M3 15h6v6m0-6-6 6' : 'M15 3h6v6m0-6-7 7M9 21H3v-6m0 6 7-7'" />
            </svg>
        </button>
    </div>
</template>

<style>
.status-expand-controls{display:flex;align-items:center;gap:.4rem;margin:0}
.status-expand-button{display:grid;place-items:center;padding:.35rem;border:1px solid #c9d6ee;border-radius:7px;background:white;color:#12307a;cursor:pointer}
.status-expand-button:hover,.status-expand-button[aria-pressed=true]{background:#eef4ff}
main:has(.status-section-expanded){padding-inline:.35rem}
main:has([data-no-footer]) > .status-section-expanded{padding:.35rem}
.status-section-expanded > .filters{margin-top:.35rem}
</style>
