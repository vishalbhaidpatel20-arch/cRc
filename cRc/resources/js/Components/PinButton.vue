<script setup>
import { computed } from 'vue';
import { usePins } from './pins';

const props = defineProps({ model: { type: Object, required: true } });
const { has, toggle } = usePins();
const pinned = computed(() => has(props.model.type, props.model.id));
const label = computed(() => pinned.value ? 'Unpin' : 'Pin to top');
</script>

<template>
    <button type="button" class="pin-btn" :class="{ on: pinned }" :data-pin="model.type" :data-id="model.id"
        :aria-pressed="pinned" :aria-label="label" :title="label" @click.stop="toggle(model.type, model.id)">
        <svg width="16" height="16" viewBox="0 0 24 24" :fill="pinned ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 3h6l-1 6 4 4v2H6v-2l4-4z"/></svg>
    </button>
</template>
