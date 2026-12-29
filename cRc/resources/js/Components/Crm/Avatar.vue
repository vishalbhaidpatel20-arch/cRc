<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <span :class="'crm-ava t-' + (model.tone ?? '')" aria-hidden="true">{{ model.initials }}</span>
</template>
