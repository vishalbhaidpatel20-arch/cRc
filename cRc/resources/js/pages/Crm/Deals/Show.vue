<script setup>
import '../../../../css/crm.css';
import CrmDealsMove from '../../../Components/Crm/Deals/Move.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmRecordPage from '../../../Components/Crm/RecordPage.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import CrmActivities from '../../../Components/Crm/Activities.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmDealsFields from '../../../Components/Crm/Deals/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <CrmRecordPage :name="model.name" type="Deal" :list-url="model.listUrl" :previous-url="model.previousDealUrl" :next-url="model.nextDealUrl"
        :sections="[{ id: 'information', label: 'Deal information' }, { id: 'history', label: 'Stage history', count: model.historyRows.length }]"
        :timeline-count="model.activities.activitiesRows.length">
        <template #heading><h2>{{ model.name }} <span :class="'pill deal-' + model.stage">{{ model.stage2 }}</span><span v-if="model.showIsActive" class="tag off">Inactive</span></h2></template>
        <template #actions>
            <CrmDealsMove :model="model.move" />
            <a v-if="model.canRecord" class="btn outline" data-modal="deal-edit" :href="model.crmDealsEditUrl">Edit</a>
            <CrmToggle :model="model.toggle" />
        </template>
        <template #notice>
            <PartialsFlash :model="model.flash" />
            <p v-if="model.showLostReason" class="crm-record-notice">{{ model.stage3 }}</p>
        </template>
        <template #summary>
            <div class="crm-record-summary">
                <div><small>Deal owner</small><strong>{{ model.owner }}</strong></div>
                <div><small>Amount</small><strong>{{ model.amount }}</strong></div>
                <div><small>Chance</small><strong>{{ model.chance }}</strong></div>
                <div><small>Expected close</small><strong>{{ model.expectedClose }}</strong></div>
            </div>
        </template>
        <template #information><h3>Deal information</h3><CrmDetails :model="model.details" /></template>
        <template #history>
            <h3>Stage history</h3>
            <DataGrid data-page-size="6"><tr><th>When</th><th>From</th><th>To</th><th>By</th></tr>
                <tr v-for="(item, index) in model.historyRows" :key="index"><td class="nw">{{ item.formattedDate }}</td><td>{{ item.from_stage }}</td><td><span :class="'pill deal-' + item.to_stage">{{ item.to_stage2 }}</span></td><td>{{ item.full_name }}</td></tr>
                <tr v-if="!model.historyRows.length"><td colspan="4" class="muted">No stage history yet.</td></tr>
            </DataGrid>
        </template>
        <template #timeline><CrmActivities :model="model.activities" /></template>
    </CrmRecordPage>

    <template v-if="model.canRecord2"><ComponentsModal :model="model.modal"><CrmDealsFields :model="model.fields" /></ComponentsModal></template>
</template>

<style>.crm-record-notice{margin:0;padding:.65rem 1rem;border-bottom:1px solid #e3e6eb;background:#f8f9fa;color:#56616d}</style>
