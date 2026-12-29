<script setup>
import DataGrid from '../../Components/DataGrid.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div data-region="details">
        <DataGrid :data-page-size="model.rows">
            <tr><th data-nosort>Detail</th><th data-nosort data-flex="4">Value</th></tr>
            <template v-for="(item1, index1) in model.detailRows" :key="index1">
                <tr><td>{{ item1.label }}</td><td v-if="item1.html" v-html="item1.html"></td><td v-else>{{ item1.value }}</td></tr>
            </template>
        </DataGrid>
    </div>
</template>
