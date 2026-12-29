<script setup>
import CrmForm from '../../../Components/Crm/Form.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <CrmForm :model="model.form" />
</template>
