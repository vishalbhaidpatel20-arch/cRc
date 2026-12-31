<script setup>
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDealsPipeline from '../../../Components/Crm/Deals/Pipeline.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmEditModal from '../../../Components/Crm/EditModal.vue';
import CrmDealsFields from '../../../Components/Crm/Deals/Fields.vue';
import PartialsPager from '../../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div hidden data-no-footer></div>
    <div class="card deals-page">
        <div class="crm-head">
            <h2>Deals</h2>
            <div class="crm-actions">
        <a class="btn outline" :href="model.crmDealsBoardUrl">Pipeline board</a>
        <a class="btn" id="new-deal-link" data-modal="deal-modal" :href="model.crmDealsCreateUrl">+ New deal</a>
    </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <CrmDealsPipeline :model="model.pipeline" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search deal name" autocomplete="off">

        <select name="stage" aria-label="Stage">
            <option value="">Any stage</option>
            <option value="open" :selected="model.selected">Open (not won or lost)</option>
            <template v-for="(item1, index1) in model.stages" :key="index1"><option :value="item1.s" :selected="item1.selected">{{ item1.s2 }}</option></template>
        </select>
        <select name="account_id" aria-label="Account">
            <option value="">Any account</option>
            <template v-for="(item1, index1) in model.filterAccountsRows" :key="index1"><option :value="item1.crm_account_id" :selected="item1.selected2">{{ item1.name }}</option></template>
        </select>
        <select name="closing" aria-label="Closing">
            <option value="">Any close date</option>
            <option value="month" :selected="model.selected2">Closing this month</option>
        </select>

            <template v-if="model.showIsNotEmpty">
                <select name="owner_id" aria-label="Owner">
                    <option value="">Any owner</option>
                    <template v-for="(item1, index1) in model.ownersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected3">{{ item1.full_name }}</option></template>
                </select>
            </template>

                <select name="status" aria-label="Active or inactive">
                    <option value="active" :selected="model.selected3">Active</option>
                    <option value="inactive" :selected="model.selected4">Inactive</option>
                    <option value="all" :selected="model.selected5">All</option>
                </select>

        </form>

        <div data-region="results">
            <DataGrid>

        <tr><th>Deal</th><th>Account</th><th>Stage</th><th>Amount</th><th>Chance</th><th>Weighted</th><th>Expected close</th><template v-if="model.showIsNotEmpty2"><th>Owner</th></template><th data-nosort></th></tr>
        <template v-if="model.recordsRows.length"><template v-for="(item1, index1) in model.recordsRows" :key="index1">
            <tr :id="'deal-' + (item1.crm_deal_id ?? '')">
                <td><a :href="item1.crmDealsShowUrl">{{ item1.name2 }}</a> <template v-if="item1.showIsActive"><span class="tag off">Inactive</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                <td><template v-if="item1.showAccount"><a :href="item1.crmAccountsShowUrl">{{ item1.name3 }}</a></template></td>
                <td><span :class="'pill deal-' + (item1.stage ?? '')">{{ item1.stage2 }}</span></td>
                <td>{{ item1.amount }}</td>
                <td>{{ item1.chance }}%</td>
                <td>{{ item1.weightedAmount }}</td>
                <td>{{ item1.formattedDate }}</td>
                <template v-if="item1.showIsNotEmpty"><td>{{ item1.full_name2 }}</td></template>
                <td style="white-space:nowrap">
                    <template v-if="item1.canD"><a :href="item1.crmDealsEditUrl" data-edit-modal="deals">Edit</a></template>
                    <CrmToggle :model="item1.toggle" />
                </td>
            </tr>
        </template></template><template v-else>
            <tr><td :colspan="model.isNotEmpty" class="muted">No deals found.</td></tr>
        </template>

            </DataGrid>

            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <CrmEditModal form-type="deals" :initial="model.editModal" />
    <ComponentsModal :model="model.modal">
        <CrmDealsFields :model="model.fields" />
    </ComponentsModal>
</template>

<style>
main:has(.deals-page){max-width:none;padding-inline:clamp(.75rem,2vw,2rem)}
.deals-page{min-width:0;padding:1.25rem;border:1px solid #e3e9f5;border-radius:16px;background:#fff;box-shadow:0 2px 8px #12307a0a}
.deals-page [data-region="results"]{min-width:0;margin-top:.65rem;padding:.55rem;border:1px solid #e3e9f5;border-radius:14px;background:#f8faff}
.deals-page [data-region="results"]>.grid-host{margin-top:0;overflow:hidden;border:1px solid #e3e9f5;border-radius:12px;background:#fff;box-shadow:0 4px 14px #12307a0d}
.deals-page [data-region="results"]>.grid-host .ag-root-wrapper{border:0;border-radius:12px}
.deals-page [data-region="results"]>.pager{padding:.45rem .35rem 0}
@media(max-width:640px){.deals-page{padding:.85rem}.deals-page [data-region="results"]{padding:.35rem}}
</style>
