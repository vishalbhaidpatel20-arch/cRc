<script setup>
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmEditModal from '../../../Components/Crm/EditModal.vue';
import CrmContactsFields from '../../../Components/Crm/Contacts/Fields.vue';
import PartialsPager from '../../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div hidden data-no-footer></div>
    <div class="card">
        <div class="crm-head">
            <h2>Contacts</h2>
            <div class="crm-actions">
        <a class="btn" id="new-contact-link" data-modal="contact-modal" :href="model.crmContactsCreateUrl">+ New contact</a>
    </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, email, phone, designation" autocomplete="off">

        <select name="account_id" aria-label="Account">
            <option value="">Any account</option>
            <template v-for="(item1, index1) in model.filterAccountsRows" :key="index1"><option :value="item1.crm_account_id" :selected="item1.selected">{{ item1.name }}</option></template>
        </select>

            <template v-if="model.showIsNotEmpty">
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
            <DataGrid>

        <tr><th>Name</th><th>Account</th><th>Designation</th><th>Email</th><th>Phone</th><th>Last contacted</th><template v-if="model.showIsNotEmpty2"><th>Owner</th></template><th data-nosort></th></tr>
        <template v-if="model.recordsRows.length"><template v-for="(item1, index1) in model.recordsRows" :key="index1">
            <tr :id="'crm-contact-' + (item1.crm_contact_id ?? '')">
                <td><a :href="item1.crmContactsShowUrl">{{ item1.name2 }}</a> <template v-if="item1.showIsActive"><span class="tag off">Inactive</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                <td><template v-if="item1.showAccount"><a :href="item1.crmAccountsShowUrl">{{ item1.name3 }}</a></template></td>
                <td>{{ item1.designation }}</td>
                <td><template v-if="item1.showEmail"><a :href="'mailto:' + (item1.email ?? '')">{{ item1.email2 }}</a></template></td>
                <td><template v-if="item1.showPhone"><a :href="'tel:' + (item1.phone ?? '')">{{ item1.phone2 }}</a></template></td>
                <td class="muted">{{ item1.formattedDate }}</td>
                <template v-if="item1.showIsNotEmpty"><td>{{ item1.full_name2 }}</td></template>
                <td style="white-space:nowrap">
                    <template v-if="item1.canC"><a :href="item1.crmContactsEditUrl" data-edit-modal="contacts">Edit</a></template>
                    <CrmToggle :model="item1.toggle" />
                </td>
            </tr>
        </template></template><template v-else>
            <tr><td :colspan="model.isNotEmpty" class="muted">No contacts found.</td></tr>
        </template>

            </DataGrid>

            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <CrmEditModal form-type="contacts" :initial="model.editModal" />
    <ComponentsModal :model="model.modal">
        <CrmContactsFields :model="model.fields" />
    </ComponentsModal>
</template>
