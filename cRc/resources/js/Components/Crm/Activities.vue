<script setup>
import CrmTimeline from './Timeline.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div data-region="activities"><CrmTimeline :rows="model.activitiesRows" /></div>
</template>
