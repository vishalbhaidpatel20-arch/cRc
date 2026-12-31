<script setup>
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmRecordPage from '../../../Components/Crm/RecordPage.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import CrmDealsMini from '../../../Components/Crm/Deals/Mini.vue';
import CrmActivities from '../../../Components/Crm/Activities.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmContactsFields from '../../../Components/Crm/Contacts/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <CrmRecordPage :name="model.name" type="Contact" :list-url="model.listUrl" :previous-url="model.previousContactUrl" :next-url="model.nextContactUrl"
        :sections="[{ id: 'information', label: 'Contact information' }, { id: 'deals', label: 'Deals', count: model.mini.dealsRows.length }]"
        :timeline-count="model.activities.activitiesRows.length">
        <template #heading><h2>{{ model.name }} <span v-if="model.showIsActive" class="tag off">Inactive</span></h2></template>
        <template #actions>
            <a v-if="model.showPhone" class="btn outline" :href="'tel:' + model.phone">Call</a>
            <a v-if="model.showEmail" class="btn outline" :href="'mailto:' + model.email">Email</a>
            <a v-if="model.showWhatsapp" class="btn outline" :href="'https://wa.me/' + model.whatsapp" target="_blank" rel="noopener">WhatsApp</a>
            <a v-if="model.canRecord" class="btn outline" data-modal="contact-edit" :href="model.crmContactsEditUrl">Edit</a>
            <CrmToggle :model="model.toggle" />
        </template>
        <template #notice><PartialsFlash :model="model.flash" /></template>
        <template #summary>
            <div class="crm-record-summary">
                <div><small>Account</small><strong>{{ model.accountName }}</strong></div>
                <div><small>Email</small><strong>{{ model.email || '—' }}</strong></div>
                <div><small>Phone</small><strong>{{ model.phone || '—' }}</strong></div>
                <div><small>Contact owner</small><strong>{{ model.owner }}</strong></div>
            </div>
        </template>
        <template #information><h3>Contact information</h3><CrmDetails :model="model.details" /></template>
        <template #deals><h3>Deals</h3><CrmDealsMini :model="model.mini" /></template>
        <template #timeline><CrmActivities :model="model.activities" /></template>
    </CrmRecordPage>

    <template v-if="model.canRecord2"><ComponentsModal :model="model.modal"><CrmContactsFields :model="model.fields" /></ComponentsModal></template>
</template>
