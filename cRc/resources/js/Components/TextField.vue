<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <label>{{ model.label }}{{ model.required }}</label>
    <input :name="model.name" :type="model.type" :value="model.inputValue" :required="model.required2" :maxlength="model.maxlength" :placeholder="model.placeholder">
    <template v-if="model.errorName"><div class="error">{{ model.message }}</div></template>
</template>
