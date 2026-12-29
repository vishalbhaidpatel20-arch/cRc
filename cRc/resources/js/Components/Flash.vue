<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div data-region="flash"><template v-if="model.showStatus"><div class="flash">{{ model.status }}</div></template></div>
</template>
