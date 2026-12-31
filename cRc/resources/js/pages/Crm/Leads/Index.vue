<script setup>
import StatusExpand from '../../../Components/StatusExpand.vue';
import { ref } from 'vue';
const filtersOpen = ref(false);
import { useStatusExpansion } from '../../../Components/statusExpansion';
const expanded = useStatusExpansion();
import CrmLeadsCards from '../../../Components/Crm/Leads/Cards.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmLeadsFields from '../../../Components/Crm/Leads/Fields.vue';
import PartialsPager from '../../../Components/Pager.vue';
import '../../../../css/crm.css';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <CrmLeadsCards v-if="!expanded" :model="model.cards" />
    <div class="card" :class="{ 'status-section-expanded': expanded }">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem">
            <h2 style="margin:0">Leads</h2>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <StatusExpand :expanded="expanded" filters :filters-open="filtersOpen"
                    @toggle="expanded = !expanded" @toggle-filters="filtersOpen = !filtersOpen" />
                <a class="btn outline" :href="model.crmReportsOwnersUrl">Owner report</a>
                <a class="btn" id="new-lead-link" data-modal="lead-modal" :href="model.crmLeadsCreateUrl">+ New lead</a>
            </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <form v-show="!expanded || filtersOpen" method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, company, email, phone" autocomplete="off">
            <template v-if="model.showLeadStatus"><input type="hidden" name="lead_status" :value="model.leadStatus"></template>
            <select name="source_id" aria-label="Source">
                <option value="">Any source</option>
                <template v-for="(item1, index1) in model.filterSourcesRows" :key="index1"><option :value="item1.crm_source_id" :selected="item1.selected">{{ item1.name }}</option></template>
            </select>
            <template v-if="model.showIsAdmin">
                <select name="owner_id" aria-label="Owner">
                    <option value="">Any owner</option>
                    <template v-for="(item1, index1) in model.ownersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected2">{{ item1.full_name }}</option></template>
                </select>
            </template>
            <select name="status" aria-label="Active or inactive">
                <option value="active" :selected="model.selected">Active</option>
                <option value="inactive" :selected="model.selected2">Inactive</option>
                <option value="all" :selected="model.selected3">All</option>
            </select>

        </form>

    <div data-region="results">
        <DataGrid :expanded="expanded" fill-page size-target="#status-page-size">
            <tr><th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Source</th><th>Status</th><th>Score</th><template v-if="model.showIsAdmin2"><th>Owner</th></template><th>Added</th><th data-nosort></th></tr>
            <template v-if="model.leadsRows.length"><template v-for="(item1, index1) in model.leadsRows" :key="index1">
                <tr :class="item1.classes" :id="'lead-' + (item1.crm_lead_id ?? '')">
                    <td><a :href="item1.crmLeadsShowUrl">{{ item1.name2 }}</a><template v-if="item1.showHighlight"> <span class="pill green">New</span></template> <template v-if="item1.showIsActive"> <span class="tag off">Inactive</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td>{{ item1.company_name }}</td>
                    <td>{{ item1.email }}</td>
                    <td>{{ item1.phone }}</td>
                    <td>{{ item1.name3 }}</td>
                    <td><span :class="'pill lead-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                    <td>{{ item1.score }}</td>
                    <template v-if="item1.showIsAdmin"><td>{{ item1.full_name2 }}</td></template>
                    <td class="muted">{{ item1.formattedDate }}</td>
                    <td style="white-space:nowrap">
                        <template v-if="item1.canL"><a :href="item1.crmLeadsEditUrl" :data-modal="'lead-edit-' + (item1.crm_lead_id2 ?? '')">Edit</a></template>
                        <form method="POST" :action="item1.crmLeadsActiveUrl" style="display:inline">
                            <input type="hidden" name="_token" :value="item1.csrf_token"> <input type="hidden" name="_method" value="PATCH">
                            <button class="btn light" type="submit">{{ item1.is_active }}</button>
                        </form>
                    </td>
                </tr>
            </template></template><template v-else>
                <tr><td :colspan="model.isAdmin" class="muted">No leads found.</td></tr>
            </template>
        </DataGrid>

        <template v-for="(item1, index1) in model.leadsRows2" :key="index1">
            <template v-if="item1.canL2">
                <ComponentsModal :model="item1.modal">
                    <CrmLeadsFields :model="item1.fields" />
                </ComponentsModal>
            </template>
        </template>
        <PartialsPager :model="model.pager" />
    </div>
    </div>

    <ComponentsModal :model="model.modal">
        <CrmLeadsFields :model="model.fields" />
    </ComponentsModal>

</template>
