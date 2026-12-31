<script setup>
import { useStatusExpansion } from '../../../Components/statusExpansion';
const expanded = useStatusExpansion();
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import LeadRecord from '../../../Components/Crm/Leads/Record.vue';
import CrmRecordNavigation from '../../../Components/Crm/RecordNavigation.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmLeadsFields from '../../../Components/Crm/Leads/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <LeadRecord :model="model" :expanded="expanded">
        <template #heading>
            <h2 style="margin:0">{{ model.name }} <span :class="'pill lead-' + (model.status ?? '')">{{ model.status2 }}</span><template v-if="model.showIsConverted"> <span class="pill lead-converted">Converted</span></template> <template v-if="model.showIsActive"> <span class="tag off">Inactive</span></template></h2>
        </template>
        <template #actions>
            <a v-if="model.showEmail" class="btn outline" :href="'mailto:' + model.email">Send email</a>
                <template v-if="model.showCanLog"><a class="btn" id="log-activity-link" data-modal="activity-modal" :href="(model.crmLeadsShowUrl ?? '') + '#log'">+ Log activity</a></template>
                <template v-if="model.canLead"><a class="btn" id="convert-lead-link" data-modal="convert-modal" :href="(model.crmLeadsShowUrl2 ?? '') + '#convert'">Convert</a></template>
                <template v-if="model.canLead2"><a class="btn outline" :data-modal="'lead-edit-' + (model.crm_lead_id ?? '')" :href="model.crmLeadsEditUrl">Edit</a></template>
                <form v-if="model.canAssign" method="POST" :action="model.assignUrl" class="lead-owner-form">
                    <input type="hidden" name="_token" :value="model.csrf_token">
                    <label for="lead-owner">Assign to</label>
                    <select id="lead-owner" name="owner_id" @change="$event.target.form.requestSubmit()">
                        <option v-for="owner in model.ownersRows" :key="owner.id" :value="owner.id" :selected="owner.selected">{{ owner.name }}</option>
                    </select>
                </form>
                <CrmRecordNavigation :previous-url="model.previousLeadUrl" :next-url="model.nextLeadUrl" type="Lead" />
        </template>
        <template #notice>
        <PartialsFlash :model="model.flash" />

        </template>
    </LeadRecord>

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

<style scoped>
.lead-notice-text{margin:0}
</style>
