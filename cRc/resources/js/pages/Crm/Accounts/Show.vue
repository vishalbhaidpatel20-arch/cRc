<script setup>
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDetails from '../../../Components/Crm/Details.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import CrmDealsMini from '../../../Components/Crm/Deals/Mini.vue';
import CrmActivities from '../../../Components/Crm/Activities.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmAccountsFields from '../../../Components/Crm/Accounts/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div class="card">
        <div class="crm-head">
            <h2>{{ model.name }} <template v-if="model.showIsActive"><span class="tag off">Inactive</span></template></h2>
            <div class="crm-actions">
                <template v-if="model.canRecord"><a class="btn outline" data-modal="account-edit" :href="model.crmAccountsEditUrl">Edit</a></template>
                <CrmToggle :model="model.toggle" />
            </div>
        </div>
        <PartialsFlash :model="model.flash" />
        <CrmDetails :model="model.details" />
    </div>

    <div class="card">
        <div class="crm-head">
            <h3 style="margin:0">Contacts</h3>
            <template v-if="model.showIsActive2"><a class="btn outline" :href="model.crmContactsIndexUrl">+ Add contact</a></template>
        </div>
        <div data-region="contacts">
            <DataGrid data-page-size="6">
                <tr><th>Name</th><th>Designation</th><th>Email</th><th>Phone</th></tr>
                <template v-if="model.contactsRows.length"><template v-for="(item1, index1) in model.contactsRows" :key="index1">
                    <tr>
                        <td><a :href="item1.crmContactsShowUrl">{{ item1.name }}</a> <template v-if="item1.showIsActive"><span class="tag off">Inactive</span></template></td>
                        <td>{{ item1.designation }}</td>
                        <td>{{ item1.email }}</td>
                        <td>{{ item1.phone }}</td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="4" class="muted">No contacts yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>

    <div class="card">
        <div class="crm-head">
            <h3 style="margin:0">Deals</h3>
            <template v-if="model.showIsActive3"><a class="btn outline" :href="model.crmDealsIndexUrl">+ Add deal</a></template>
        </div>
        <CrmDealsMini :model="model.mini" />
    </div>

    <CrmActivities :model="model.activities" />

    <template v-if="model.canRecord2">
        <ComponentsModal :model="model.modal">
            <CrmAccountsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
