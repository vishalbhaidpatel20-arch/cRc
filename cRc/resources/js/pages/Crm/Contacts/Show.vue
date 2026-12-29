<script setup>
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import CrmDealsMini from '../../../Components/Crm/Deals/Mini.vue';
import CrmActivities from '../../../Components/Crm/Activities.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmContactsFields from '../../../Components/Crm/Contacts/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div class="card">
        <div class="crm-head">
            <h2>{{ model.name }} <template v-if="model.showIsActive"><span class="tag off">Inactive</span></template></h2>
            <div class="crm-actions">
                <template v-if="model.showPhone"><a class="btn outline" :href="'tel:' + (model.phone ?? '')">Call</a></template>
                <template v-if="model.showEmail"><a class="btn outline" :href="'mailto:' + (model.email ?? '')">Email</a></template>
                <template v-if="model.showWhatsapp"><a class="btn outline" :href="'https://wa.me/' + (model.whatsapp ?? '')" target="_blank" rel="noopener">WhatsApp</a></template>
                <template v-if="model.canRecord"><a class="btn outline" data-modal="contact-edit" :href="model.crmContactsEditUrl">Edit</a></template>
                <CrmToggle :model="model.toggle" />
            </div>
        </div>
        <PartialsFlash :model="model.flash" />
        <CrmDetails :model="model.details" />
    </div>

    <div class="card">
        <h3 style="margin-top:0">Deals</h3>
        <CrmDealsMini :model="model.mini" />
    </div>

    <CrmActivities :model="model.activities" />

    <template v-if="model.canRecord2">
        <ComponentsModal :model="model.modal">
            <CrmContactsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
