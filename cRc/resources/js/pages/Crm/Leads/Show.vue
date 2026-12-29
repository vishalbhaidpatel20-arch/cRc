<script setup>
import '../../../../css/crm.css';
import CrmLeadsCards from '../../../Components/Crm/Leads/Cards.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmLeadsFields from '../../../Components/Crm/Leads/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <CrmLeadsCards :model="model.cards" />
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem">
            <h2 style="margin:0">{{ model.name }} <span :class="'pill lead-' + (model.status ?? '')">{{ model.status2 }}</span><template v-if="model.showIsConverted"> <span class="pill lead-converted">Converted</span></template> <template v-if="model.showIsActive"> <span class="tag off">Inactive</span></template></h2>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <template v-if="model.showCanLog"><a class="btn" id="log-activity-link" data-modal="activity-modal" :href="(model.crmLeadsShowUrl ?? '') + '#log'">+ Log activity</a></template>
                <template v-if="model.canLead"><a class="btn" id="convert-lead-link" data-modal="convert-modal" :href="(model.crmLeadsShowUrl2 ?? '') + '#convert'">Convert</a></template>
                <template v-if="model.canLead2"><a class="btn outline" :data-modal="'lead-edit-' + (model.crm_lead_id ?? '')" :href="model.crmLeadsEditUrl">Edit</a></template>
            </div>
        </div>
        <PartialsFlash :model="model.flash" />
        <template v-if="model.showIsConverted2">
            <p class="muted" style="margin:.4rem 0 0">Converted {{ model.formattedDate }}: it is final and read-only.
                <template v-if="model.showConvertedAccount"> Account <a :href="model.crmAccountsShowUrl">{{ model.name2 }}</a>.</template>
                <template v-if="model.showConvertedContact"> Contact <a :href="model.crmContactsShowUrl">{{ model.name3 }}</a>.</template>
                <template v-if="model.showConvertedDeal"> Deal <a :href="model.crmDealsShowUrl">{{ model.name4 }}</a>.</template>
            </p>
        </template><template v-else-if="model.showIsClosed"><p class="muted" style="margin:.4rem 0 0">This lead is {{ model.status3 }}: it is final and read-only.</p>
        </template><template v-else-if="model.showStatus"><p class="muted" style="margin:.4rem 0 0">Once this lead is qualified it can be converted into an account, a contact and a deal.</p></template>

        <div data-region="details">
            <DataGrid data-page-size="8">
                <tr><th data-nosort>Detail</th><th data-nosort data-flex="4">Value</th></tr>
                <tr><td>Company</td><td>{{ model.company_name }}</td></tr>
                <tr><td>Email</td><td><template v-if="model.showEmail"><a :href="'mailto:' + (model.email ?? '')">{{ model.email2 }}</a></template><template v-else> — </template></td></tr>
                <tr><td>Phone</td><td><template v-if="model.showPhone"><a :href="'tel:' + (model.phone ?? '')">{{ model.phone2 }}</a></template><template v-else> — </template></td></tr>
                <tr><td>Source</td><td>{{ model.name5 }}</td></tr>
                <tr><td>Campaign</td><td><template v-if="model.showCampaign"><a :href="model.crmCampaignsShowUrl">{{ model.name6 }}</a></template><template v-else> — </template></td></tr>
                <tr><td>Score</td><td>{{ model.score }} / 100</td></tr>
                <tr><td>Owner</td><td>{{ model.full_name }}</td></tr>
                <tr><td>Added</td><td>{{ model.formattedDate2 }}</td></tr>
            </DataGrid>
        </div>
    </div>

    <div class="card" id="log">
        <h3 style="margin-top:0">Activities</h3>
        <template v-if="model.showIsEmpty">
            <p class="muted" style="margin-top:0">Log at least one activity before this lead can be marked as lost.</p>
        </template>
        <div data-region="activities">
            <DataGrid data-page-size="6">
                <tr><th>When</th><th>Kind</th><th data-flex="4" data-nosort>What happened</th><th>By</th></tr>
                <template v-if="model.activitiesRows.length"><template v-for="(item1, index1) in model.activitiesRows" :key="index1">
                    <tr>
                        <td class="nw">{{ item1.formattedDate }}</td>
                        <td><span class="pill">{{ item1.kind }}</span></td>
                        <td><span style="white-space:pre-wrap">{{ item1.title }}{{ item1.body }}</span></td>
                        <td>{{ item1.full_name }}</td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="4" class="muted">No activities yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>

    <template v-if="model.showCanLog2">
        <ComponentsModal :model="model.modal">

            <label>Kind *</label>
            <select name="kind" required>
                <template v-for="(item1, index1) in model.kindsRows" :key="index1"><option :value="item1.k" :selected="item1.selected">{{ item1.k2 }}</option></template>
            </select>
            <template v-if="model.showKind"><div class="error">{{ model.kind }}</div></template>

            <label>What happened *</label>
            <textarea name="body" rows="4" required maxlength="2000" :value="model.active"></textarea>
            <template v-if="model.showBody"><div class="error">{{ model.body }}</div></template>

            <label>When (leave empty for now)</label>
            <input type="datetime-local" name="occurred_at" :value="model.active2">
            <template v-if="model.showOccurredAt"><div class="error">{{ model.occurred_at }}</div></template>
        </ComponentsModal>
    </template>

    <template v-if="model.canLead3">
        <ComponentsModal :model="model.modal2">

            <label>Account *</label>
            <select name="account_mode">
                <option value="new" :selected="model.selected">New account</option>
                <option value="existing" :selected="model.selected2" :disabled="model.disabled">Existing account</option>
            </select>
            <label>New account name</label>
            <input name="account_name" :value="model.company_name2" maxlength="150">
            <template v-if="model.showAccountName"><div class="error">{{ model.account_name }}</div></template>
            <label>Or an existing account</label>
            <select name="crm_account_id">
                <option value="">Choose…</option>
                <template v-for="(item1, index1) in model.convertAccountsRows" :key="index1"><option :value="item1.crm_account_id" :selected="item1.selected2">{{ item1.name }}</option></template>
            </select>
            <template v-if="model.showCrmAccountId"><div class="error">{{ model.crm_account_id }}</div></template>

            <label>Contact name *</label>
            <input name="contact_name" :value="model.name7" required maxlength="120">
            <template v-if="model.showContactName"><div class="error">{{ model.contact_name }}</div></template>
            <label>Contact email</label>
            <input name="contact_email" type="email" :value="model.email3" maxlength="190">
            <template v-if="model.showContactEmail"><div class="error">{{ model.contact_email }}</div></template>
            <label>Contact phone</label>
            <input name="contact_phone" :value="model.phone3" maxlength="30" inputmode="tel">

            <label><input type="checkbox" name="create_deal" value="1" :checked="model.checked"> Also create a deal</label>
            <label>Deal name</label>
            <input name="deal_name" :value="model.company_name3" maxlength="150">
            <template v-if="model.showDealName"><div class="error">{{ model.deal_name }}</div></template>
            <label>Deal amount</label>
            <input name="deal_amount" type="number" min="0" step="0.01" :value="model.deal_amount" inputmode="decimal">
            <template v-if="model.showDealAmount"><div class="error">{{ model.deal_amount2 }}</div></template>
            <label>Expected close</label>
            <input name="deal_expected_close" type="date" :value="model.deal_expected_close">
            <template v-if="model.showLead"><div class="error">{{ model.lead }}</div></template>
        </ComponentsModal>
    </template>

    <template v-if="model.canLead4">
        <ComponentsModal :model="model.modal3">
            <CrmLeadsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
