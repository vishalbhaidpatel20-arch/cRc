<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-for="(item1, index1) in model.tabsRows" :key="index1">
        <input type="radio" :name="item1.name" :id="(item1.name2 ?? '') + '-' + (item1.key ?? '')" :value="item1.key2" :checked="item1.checked">
    </template>
    <div class="crm-tablist" role="presentation">
        <template v-for="(item1, index1) in model.tabsRows2" :key="index1"><label :for="(item1.name3 ?? '') + '-' + (item1.key3 ?? '')">{{ item1.label }}</label></template>
    </div>
</template>
