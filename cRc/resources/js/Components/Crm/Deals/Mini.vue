<script setup>
import DataGrid from '../../../Components/DataGrid.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div data-region="deals">
        <DataGrid data-page-size="6">
            <tr><th>Deal</th><th>Stage</th><th>Amount</th><th>Expected close</th></tr>
            <template v-if="model.dealsRows.length"><template v-for="(item1, index1) in model.dealsRows" :key="index1">
                <tr>
                    <td><a :href="item1.crmDealsShowUrl">{{ item1.name }}</a></td>
                    <td><span :class="'pill deal-' + (item1.stage ?? '')">{{ item1.stage2 }}</span></td>
                    <td>{{ item1.amount }}</td>
                    <td>{{ item1.formattedDate }}</td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="4" class="muted">No deals yet.</td></tr>
            </template>
        </DataGrid>
    </div>
</template>
