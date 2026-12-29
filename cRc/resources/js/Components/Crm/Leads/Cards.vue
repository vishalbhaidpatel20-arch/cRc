<script setup>
import PartialsStatusCards from '../../../Components/StatusCards.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <PartialsStatusCards :model="model.statusCards" />
</template>
