<script setup>
import DataGrid from '../../../Components/DataGrid.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <h2 style="margin-top:0">Owner report</h2>
        <p class="muted" style="margin-top:0">Active leads per owner by status, and the activities logged on them.{{ model.isAdmin }}</p>

        <div data-region="results">
            <DataGrid>
                <tr><th data-flex="2">Owner</th><th>Leads</th><template v-for="(item1, index1) in model.statuses" :key="index1"><th>{{ item1.st }}</th></template><th>Activities</th></tr>
                <template v-if="model.detailRows.length"><template v-for="(item1, index1) in model.detailRows" :key="index1">
                    <tr>
                        <td>{{ item1.owner_name }}</td>
                        <td>{{ item1.total }}</td>
                        <template v-for="(item2, index2) in item1.statuses" :key="index2"><td>{{ item2.st }}</td></template>
                        <td>{{ item1.activities }}</td>
                    </tr>
                </template></template><template v-else>
                    <tr><td :colspan="model.statuses" class="muted">No leads yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>
</template>
