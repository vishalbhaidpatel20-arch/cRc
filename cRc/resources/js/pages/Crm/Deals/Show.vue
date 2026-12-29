<script setup>
import '../../../../css/crm.css';
import CrmDealsMove from '../../../Components/Crm/Deals/Move.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import CrmActivities from '../../../Components/Crm/Activities.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmDealsFields from '../../../Components/Crm/Deals/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div class="card">
        <div class="crm-head">
            <h2>{{ model.name }} <span :class="'pill deal-' + (model.stage ?? '')">{{ model.stage2 }}</span> <template v-if="model.showIsActive"><span class="tag off">Inactive</span></template></h2>
            <div class="crm-actions">
                <CrmDealsMove :model="model.move" />
                <template v-if="model.canRecord"><a class="btn outline" data-modal="deal-edit" :href="model.crmDealsEditUrl">Edit</a></template>
                <CrmToggle :model="model.toggle" />
            </div>
        </div>
        <PartialsFlash :model="model.flash" />
        <template v-if="model.showLostReason"><div class="error">{{ model.stage3 }}</div></template>
        <template v-if="model.showIsClosed"><p class="muted" style="margin:.4rem 0 0">This deal is {{ model.stage4 }}: it is final and read-only.</p></template>
        <CrmDetails :model="model.details" />
    </div>

    <div class="card">
        <h3 style="margin-top:0">Stage history</h3>
        <div data-region="history">
            <DataGrid data-page-size="6">
                <tr><th>When</th><th>From</th><th>To</th><th>By</th></tr>
                <template v-for="(item1, index1) in model.historyRows" :key="index1">
                    <tr>
                        <td class="nw">{{ item1.formattedDate }}</td>
                        <td>{{ item1.from_stage }}</td>
                        <td><span :class="'pill deal-' + (item1.to_stage ?? '')">{{ item1.to_stage2 }}</span></td>
                        <td>{{ item1.full_name }}</td>
                    </tr>
                </template>
            </DataGrid>
        </div>
    </div>

    <CrmActivities :model="model.activities" />

    <template v-if="model.canRecord2">
        <ComponentsModal :model="model.modal">
            <CrmDealsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
