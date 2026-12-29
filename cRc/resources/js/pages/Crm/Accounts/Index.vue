<script setup>
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmEditModal from '../../../Components/Crm/EditModal.vue';
import CrmAccountsFields from '../../../Components/Crm/Accounts/Fields.vue';
import PartialsPager from '../../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div hidden data-no-footer></div>
    <div class="card">
        <div class="crm-head">
            <h2>Accounts</h2>
            <div class="crm-actions">
        <a class="btn" id="new-account-link" data-modal="account-modal" :href="model.crmAccountsCreateUrl">+ New account</a>
    </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, industry, city, email, phone" autocomplete="off">

        <select name="industry" aria-label="Industry">
            <option value="">Any industry</option>
            <template v-for="(item1, index1) in model.industryRows" :key="index1"><option :value="item1.v" :selected="item1.selected">{{ item1.v2 }}</option></template>
        </select>
        <select name="city" aria-label="City">
            <option value="">Any city</option>
            <template v-for="(item1, index1) in model.cityRows" :key="index1"><option :value="item1.v3" :selected="item1.selected2">{{ item1.v4 }}</option></template>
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

        <tr><th>Name</th><th>Industry</th><th>City</th><th>Contacts</th><th>Open deals</th><template v-if="model.showIsNotEmpty2"><th>Owner</th></template><th>Added</th><th data-nosort></th></tr>
        <template v-if="model.recordsRows.length"><template v-for="(item1, index1) in model.recordsRows" :key="index1">
            <tr :id="'account-' + (item1.crm_account_id ?? '')">
                <td><a :href="item1.crmAccountsShowUrl">{{ item1.name }}</a> <template v-if="item1.showIsActive"><span class="tag off">Inactive</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                <td>{{ item1.industry }}</td>
                <td>{{ item1.city }}</td>
                <td>{{ item1.contacts_count }}</td>
                <td>{{ item1.open_deals_count }}</td>
                <template v-if="item1.showIsNotEmpty"><td>{{ item1.full_name2 }}</td></template>
                <td class="muted">{{ item1.formattedDate }}</td>
                <td style="white-space:nowrap">
                    <template v-if="item1.canA"><a :href="item1.crmAccountsEditUrl" data-edit-modal="accounts">Edit</a></template>
                    <CrmToggle :model="item1.toggle" />
                </td>
            </tr>
        </template></template><template v-else>
            <tr><td :colspan="model.isNotEmpty" class="muted">No accounts found.</td></tr>
        </template>

            </DataGrid>

            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <CrmEditModal form-type="accounts" :initial="model.editModal" />
    <ComponentsModal :model="model.modal">
        <CrmAccountsFields :model="model.fields" />
    </ComponentsModal>
</template>
