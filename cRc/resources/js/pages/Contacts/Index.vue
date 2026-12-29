<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsPager from '../../Components/Pager.vue';
import ComponentsModal from '../../Components/Modal.vue';
import ContactsFields from '../../Components/Contacts/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Contacts</h2>
            <template v-if="model.showIsAdmin"><a class="btn" id="new-contact-link" data-modal="contact-modal" :href="model.contactsCreateUrl">+ New contact</a></template>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, email, phone, position, company" autocomplete="off">
            <select name="company_id">
                <option value="">All companies</option>
                <template v-for="(item1, index1) in model.companiesRows" :key="index1">
                    <option :value="item1.company_id" :selected="item1.selected">{{ item1.name }}</option>
                </template>
            </select>
            <select name="status">
                <option value="active" :selected="model.selected">Active</option>
                <option value="inactive" :selected="model.selected2">Inactive</option>
                <option value="all" :selected="model.selected3">All</option>
            </select>
            <input name="phone" :value="model.phone" placeholder="Phone number" title="Part of the phone or WhatsApp number" inputmode="tel" autocomplete="off">
            <input name="email" :value="model.email" placeholder="Email ID" title="Part of the email address" autocomplete="off">
            <select name="contacted" aria-label="Last contacted">
                <option value="">Last contacted: any</option>
                <template v-for="(item1, index1) in model.contactedChoicesRows" :key="index1"><option :value="item1.value" :selected="item1.selected2">{{ item1.label }}</option></template>
            </select>

        </form>

    <div data-region="results">
        <DataGrid>
            <tr><th>Name</th><th>Company</th><th>Position</th><th>Phone</th><th>Email</th><th>Last contacted</th><th>Status</th></tr>
            <template v-if="model.contactsRows.length"><template v-for="(item1, index1) in model.contactsRows" :key="index1">
                <tr :class="item1.classes" :id="'contact-' + (item1.contact_id ?? '')">
                    <td><a :href="item1.contactsShowUrl">{{ item1.full_name }}</a> <template v-if="item1.showIsPrimary"><span class="tag">Primary</span></template> <template v-if="item1.showHighlight"><span class="pill green">New</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td><a :href="item1.companiesShowUrl">{{ item1.name2 }}</a></td>
                    <td>{{ item1.position }}</td>
                    <td>{{ item1.phone }}</td>
                    <td>{{ item1.email }}</td>
                    <td class="muted">{{ item1.formattedDate }}</td>
                    <td><span :class="'tag ' + (item1.is_active ?? '')">{{ item1.is_active2 }}</span></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="7" class="muted">No contacts found.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>
    </div>

    <template v-if="model.showIsAdmin2">
        <ComponentsModal :model="model.modal">
            <ContactsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
