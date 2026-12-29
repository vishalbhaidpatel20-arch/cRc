<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <span :class="(model.class ?? '') + ' ' + (model.logo ?? '')" aria-hidden="true"><template v-if="model.showLogo"><img :src="model.logo2" alt="" loading="lazy"></template><template v-else>{{ model.name }}</template></span>
</template>
