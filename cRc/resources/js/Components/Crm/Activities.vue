<script setup>
import DataGrid from '../../Components/DataGrid.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card">
        <h3 style="margin-top:0">Activities</h3>
        <div data-region="activities">
            <DataGrid data-page-size="6">
                <tr><th>When</th><th>Kind</th><th data-flex="3" data-nosort>What</th><th>Status</th><th>By / for</th></tr>
                <template v-if="model.activitiesRows.length"><template v-for="(item1, index1) in model.activitiesRows" :key="index1">
                    <tr>
                        <td class="nw">{{ item1.formattedDate }}</td>
                        <td><span class="pill">{{ item1.kind }}</span></td>
                        <td><span style="white-space:pre-wrap">{{ item1.title }}{{ item1.body }}</span></td>
                        <td><span :class="'pill act-' + (item1.isOverdue ?? '')">{{ item1.isOverdue2 }}</span><template v-if="item1.showOutcome"> <span class="muted">{{ item1.outcome }}</span></template></td>
                        <td>{{ item1.full_name }}</td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="5" class="muted">No activities yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>
</template>
