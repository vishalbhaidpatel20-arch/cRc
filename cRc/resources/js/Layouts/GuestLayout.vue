<script setup>
defineProps({ title: String, landing: Boolean, model: Object });
</script>

<template>
    <slot v-if="landing" />
    <div v-else class="app-body"><main><slot /></main></div>
</template>
