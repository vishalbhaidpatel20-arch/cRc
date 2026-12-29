<script setup>
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmCampaignsFields from '../../../Components/Crm/Campaigns/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div class="card">
        <div class="crm-head">
            <h2>{{ model.name }} <span :class="'pill camp-' + (model.status ?? '')">{{ model.status2 }}</span> <template v-if="model.showIsActive"><span class="tag off">Inactive</span></template></h2>
            <div class="crm-actions">
                <template v-if="model.canRecord"><a class="btn" id="add-members-link" data-modal="members-modal" :href="(model.crmCampaignsShowUrl ?? '') + '#members'">+ Add members</a></template>
                <template v-if="model.canRecord2"><a class="btn outline" data-modal="campaign-edit" :href="model.crmCampaignsEditUrl">Edit</a></template>
                <CrmToggle :model="model.toggle" />
            </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <div class="crm-stats" data-region="results">
            <div class="crm-stat"><span>Members</span><b>{{ model.members }}</b></div>
            <div class="crm-stat"><span>Contacted</span><b>{{ model.contacted }}</b></div>
            <div class="crm-stat"><span>Responded</span><b>{{ model.responded }}</b><span>{{ model.members2 }}</span></div>
            <div class="crm-stat"><span>Leads from it</span><b>{{ model.leads }}</b><span>{{ model.converted }} converted</span></div>
            <div class="crm-stat"><span>Deals won</span><b>{{ model.deals_won }}</b><span>{{ model.won_amount }}</span></div>
        </div>

        <CrmDetails :model="model.details" />
    </div>

    <div class="card" id="members">
        <h3 style="margin-top:0">Members</h3>
        <div data-region="members">
            <DataGrid data-page-size="10">
                <tr><th>Name</th><th>Type</th><th>Email</th><th>Status</th><th>Responded</th><th data-nosort></th></tr>
                <template v-if="model.membersRows.length"><template v-for="(item1, index1) in model.membersRows" :key="index1">
                    <tr>
                        <td><template v-if="item1.showLead"><a :href="item1.crmLeadsShowUrl">{{ item1.name }}</a></template><template v-else-if="item1.showContact"><a :href="item1.crmContactsShowUrl">{{ item1.name2 }}</a></template></td>
                        <td>{{ item1.lead }}</td>
                        <td>{{ item1.email }}</td>
                        <td><span :class="'pill mem-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                        <td class="muted">{{ item1.formattedDate }}</td>
                        <td style="white-space:nowrap">
                            <template v-if="item1.canRecord">
                                <form method="POST" :action="item1.crmCampaignsMembersStatusUrl" style="display:inline-flex;gap:.3rem">
                                    <input type="hidden" name="_token" :value="item1.csrf_token"> <input type="hidden" name="_method" value="PATCH">
                                    <select name="status" aria-label="Member status">
                                        <template v-for="(item2, index2) in item1.statuses" :key="index2"><option :value="item2.s" :selected="item2.selected">{{ item2.s2 }}</option></template>
                                    </select>
                                    <button class="btn light" type="submit">Save</button>
                                </form>
                            </template>
                        </td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="6" class="muted">No members yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>

    <template v-if="model.canRecord3">
        <ComponentsModal :model="model.modal">

            <label>Leads</label>
            <select name="lead_ids[]" multiple size="6">
                <template v-for="(item1, index1) in model.pickLeadsRows" :key="index1"><option :value="item1.crm_lead_id" :selected="item1.selected">{{ item1.name3 }}</option></template>
            </select>
            <template v-if="model.showLeadIds"><div class="error">{{ model.lead_ids }}</div></template>
            <label>Contacts</label>
            <select name="contact_ids[]" multiple size="6">
                <template v-for="(item1, index1) in model.pickContactsRows" :key="index1"><option :value="item1.crm_contact_id" :selected="item1.selected2">{{ item1.name4 }}</option></template>
            </select>
            <template v-if="model.showContactIds"><div class="error">{{ model.contact_ids }}</div></template>
        </ComponentsModal>
    </template>

    <template v-if="model.canRecord4">
        <ComponentsModal :model="model.modal2">
            <CrmCampaignsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
