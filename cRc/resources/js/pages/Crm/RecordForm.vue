<script setup>
import CrmAccountsFields from '../../Components/Crm/Accounts/Fields.vue';
import CrmCampaignsFields from '../../Components/Crm/Campaigns/Fields.vue';
import CrmContactsFields from '../../Components/Crm/Contacts/Fields.vue';
import CrmDealsFields from '../../Components/Crm/Deals/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card f" style="max-width:560px">
        <h2 style="margin-top:0">{{ model.heading }}</h2>
        <form method="POST" :action="model.crmUrl">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <template v-if="model.showEditing"> <input type="hidden" name="_method" value="PUT"> </template>

            <template v-if="model.showSlug"><CrmAccountsFields :model="model.fields" /></template>
    <template v-if="model.showSlug2"><CrmCampaignsFields :model="model.fields2" /></template>
    <template v-if="model.showSlug3"><CrmContactsFields :model="model.fields3" /></template>
    <template v-if="model.showSlug4"><CrmDealsFields :model="model.fields4" /></template>

            <button class="btn" type="submit">{{ model.editing }}</button>
            <a :href="model.crmUrl2" style="margin-left:1rem">Cancel</a>
        </form>
    </div>
</template>
