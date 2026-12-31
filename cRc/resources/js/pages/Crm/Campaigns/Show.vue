<script setup>
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmRecordPage from '../../../Components/Crm/RecordPage.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmCampaignsFields from '../../../Components/Crm/Campaigns/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <CrmRecordPage :name="model.name" type="Campaign" :list-url="model.listUrl"
        :sections="[{ id: 'information', label: 'Campaign information' }, { id: 'members', label: 'Members', count: model.members }]">
        <template #heading><h2>{{ model.name }} <span :class="'pill camp-' + model.status">{{ model.status2 }}</span><span v-if="model.showIsActive" class="tag off">Inactive</span></h2></template>
        <template #actions>
            <a v-if="model.canRecord" class="btn" id="add-members-link" data-modal="members-modal" :href="(model.crmCampaignsShowUrl ?? '') + '#members'">+ Add members</a>
            <a v-if="model.canRecord2" class="btn outline" data-modal="campaign-edit" :href="model.crmCampaignsEditUrl">Edit</a>
            <CrmToggle :model="model.toggle" />
        </template>
        <template #notice><PartialsFlash :model="model.flash" /></template>
        <template #summary>
            <div class="crm-record-summary crm-campaign-summary">
                <div><small>Members</small><strong>{{ model.members }}</strong></div>
                <div><small>Contacted</small><strong>{{ model.contacted }}</strong></div>
                <div><small>Responded</small><strong>{{ model.responded }} ({{ model.members2 }})</strong></div>
                <div><small>Leads</small><strong>{{ model.leads }}</strong><small>{{ model.converted }} converted</small></div>
                <div><small>Deals won</small><strong>{{ model.deals_won }}</strong><small>{{ model.won_amount }}</small></div>
            </div>
        </template>
        <template #information><h3>Campaign information</h3><CrmDetails :model="model.details" /></template>
        <template #members>
            <div class="crm-campaign-members-heading"><h3>Members</h3><a v-if="model.canRecord" class="btn outline" data-modal="members-modal" :href="(model.crmCampaignsShowUrl ?? '') + '#members'">+ Add members</a></div>
            <DataGrid data-page-size="10">
                <tr><th>Name</th><th>Type</th><th>Email</th><th>Status</th><th>Responded</th><th data-nosort></th></tr>
                <tr v-for="(item, index) in model.membersRows" :key="index">
                    <td><a v-if="item.showLead" :href="item.crmLeadsShowUrl">{{ item.name }}</a><a v-else-if="item.showContact" :href="item.crmContactsShowUrl">{{ item.name2 }}</a></td>
                    <td>{{ item.lead }}</td><td>{{ item.email }}</td><td><span :class="'pill mem-' + item.status">{{ item.status2 }}</span></td><td class="muted">{{ item.formattedDate }}</td>
                    <td style="white-space:nowrap"><form v-if="item.canRecord" method="POST" :action="item.crmCampaignsMembersStatusUrl" style="display:inline-flex;gap:.3rem"><input type="hidden" name="_token" :value="item.csrf_token"><input type="hidden" name="_method" value="PATCH"><select name="status" aria-label="Member status"><option v-for="status in item.statuses" :key="status.s" :value="status.s" :selected="status.selected">{{ status.s2 }}</option></select><button class="btn light" type="submit">Save</button></form></td>
                </tr>
                <tr v-if="!model.membersRows.length"><td colspan="6" class="muted">No members yet.</td></tr>
            </DataGrid>
        </template>
    </CrmRecordPage>

    <template v-if="model.canRecord3"><ComponentsModal :model="model.modal"><label>Leads</label><select name="lead_ids[]" multiple size="6"><option v-for="lead in model.pickLeadsRows" :key="lead.crm_lead_id" :value="lead.crm_lead_id" :selected="lead.selected">{{ lead.name3 }}</option></select><div v-if="model.showLeadIds" class="error">{{ model.lead_ids }}</div><label>Contacts</label><select name="contact_ids[]" multiple size="6"><option v-for="contact in model.pickContactsRows" :key="contact.crm_contact_id" :value="contact.crm_contact_id" :selected="contact.selected2">{{ contact.name4 }}</option></select><div v-if="model.showContactIds" class="error">{{ model.contact_ids }}</div></ComponentsModal></template>
    <template v-if="model.canRecord4"><ComponentsModal :model="model.modal2"><CrmCampaignsFields :model="model.fields" /></ComponentsModal></template>
</template>

<style>.crm-campaign-summary{grid-template-columns:repeat(5,minmax(0,1fr))}.crm-campaign-members-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:.8rem}.crm-campaign-members-heading h3{margin:0}@media(max-width:760px){.crm-campaign-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>
