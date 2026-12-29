<script setup>
import PartialsFormFields from '../../Components/FormFields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <PartialsFormFields :model="model.formFields" />
</template>
