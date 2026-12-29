<script setup>
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmEditModal from '../../../Components/Crm/EditModal.vue';
import CrmCampaignsFields from '../../../Components/Crm/Campaigns/Fields.vue';
import PartialsPager from '../../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div hidden data-no-footer></div>
    <div class="card">
        <div class="crm-head">
            <h2>Campaigns</h2>
            <div class="crm-actions">
        <a class="btn" id="new-campaign-link" data-modal="campaign-modal" :href="model.crmCampaignsCreateUrl">+ New campaign</a>
    </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search campaign name" autocomplete="off">

        <select name="campaign_status" aria-label="Campaign status">
            <option value="">Any status</option>
            <template v-for="(item1, index1) in model.statuses" :key="index1"><option :value="item1.s" :selected="item1.selected">{{ item1.s2 }}</option></template>
        </select>
        <select name="channel" aria-label="Channel">
            <option value="">Any channel</option>
            <template v-for="(item1, index1) in model.channels" :key="index1"><option :value="item1.c" :selected="item1.selected2">{{ item1.c2 }}</option></template>
        </select>

            <template v-if="model.showIsNotEmpty">
                <select name="owner_id" aria-label="Owner">
                    <option value="">Any owner</option>
                    <template v-for="(item1, index1) in model.ownersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected3">{{ item1.full_name }}</option></template>
                </select>
            </template>

                <select name="status" aria-label="Active or inactive">
                    <option value="active" :selected="model.selected">Active</option>
                    <option value="inactive" :selected="model.selected2">Inactive</option>
                    <option value="all" :selected="model.selected3">All</option>
                </select>

        </form>

        <div data-region="results">
            <DataGrid>

        <tr><th>Campaign</th><th>Channel</th><th>Status</th><th>Starts</th><th>Ends</th><th>Budget</th><th>Members</th><th>Responded</th><th>Leads</th><template v-if="model.showIsNotEmpty2"><th>Owner</th></template><th data-nosort></th></tr>
        <template v-if="model.recordsRows.length"><template v-for="(item1, index1) in model.recordsRows" :key="index1">
            <tr :id="'campaign-' + (item1.crm_campaign_id ?? '')">
                <td><a :href="item1.crmCampaignsShowUrl">{{ item1.name }}</a> <template v-if="item1.showIsActive"><span class="tag off">Inactive</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                <td>{{ item1.channel }}</td>
                <td><span :class="'pill camp-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                <td>{{ item1.formattedDate }}</td>
                <td>{{ item1.formattedDate2 }}</td>
                <td>{{ item1.budget }}</td>
                <td>{{ item1.members_count }}</td>
                <td>{{ item1.responded_count }}</td>
                <td>{{ item1.leads_count }}</td>
                <template v-if="item1.showIsNotEmpty"><td>{{ item1.full_name2 }}</td></template>
                <td style="white-space:nowrap">
                    <template v-if="item1.canC"><a :href="item1.crmCampaignsEditUrl" data-edit-modal="campaigns">Edit</a></template>
                    <CrmToggle :model="item1.toggle" />
                </td>
            </tr>
        </template></template><template v-else>
            <tr><td :colspan="model.isNotEmpty" class="muted">No campaigns found.</td></tr>
        </template>

            </DataGrid>

            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <CrmEditModal form-type="campaigns" :initial="model.editModal" />
    <ComponentsModal :model="model.modal">
        <CrmCampaignsFields :model="model.fields" />
    </ComponentsModal>
</template>
