<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <dl class="crm-record-info" data-region="details">
        <div v-for="item1 in model.detailRows" :key="item1.label">
            <dt>{{ item1.label }}</dt>
            <dd v-if="item1.html" v-html="item1.html"></dd>
            <dd v-else>{{ item1.value || '—' }}</dd>
        </div>
    </dl>
</template>
