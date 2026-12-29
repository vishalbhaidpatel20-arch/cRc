<script setup>
import { onMounted, ref } from 'vue';
import PinButton from './PinButton.vue';

const props = defineProps({ params: { type: Object, required: true } });
const row = props.params.data;
const content = ref();

// AG Grid creates a new cell on paging. Keep the action mounted as a live Vue component.
onMounted(() => {
    const source = row.cells[row.pin.column].cloneNode(true);
    source.querySelector('[data-pin]').remove();
    content.value.replaceChildren(...source.childNodes);
});
</script>

<template>
    <span class="desk-cell" :title="row.text[row.pin.column]">
        <span ref="content" style="display:contents"></span>
        <PinButton :model="row.pin" />
    </span>
</template>
