<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <span :class="(model.class ?? '') + ' ' + (model.photo ?? '')" aria-hidden="true"><template v-if="model.showPhoto"><img :src="model.photo2" alt=""></template><template v-else>{{ model.initials }}</template></span>
</template>
