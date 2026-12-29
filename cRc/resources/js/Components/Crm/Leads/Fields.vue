<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <label>Name *</label>
    <input name="name" :value="model.name" required maxlength="120">
    <template v-if="model.showName"><div class="error">{{ model.name2 }}</div></template>

    <label>Company</label>
    <input name="company_name" :value="model.company_name" maxlength="150">
    <template v-if="model.showCompanyName"><div class="error">{{ model.company_name2 }}</div></template>

    <label>Email</label>
    <input name="email" type="email" :value="model.email" maxlength="190">
    <template v-if="model.showEmail"><div class="error">{{ model.email2 }}</div></template>

    <label>Phone</label>
    <input name="phone" :value="model.phone" maxlength="30" inputmode="tel">
    <template v-if="model.showPhone"><div class="error">{{ model.phone2 }}</div></template>

    <label>Source</label>
    <select name="crm_source_id">
        <option value="">No source</option>
        <template v-for="(item1, index1) in model.sourcesRows" :key="index1"><option :value="item1.crm_source_id" :selected="item1.selected">{{ item1.name }}</option></template>
    </select>
    <template v-if="model.showCrmSourceId"><div class="error">{{ model.crm_source_id }}</div></template>

    <template v-if="model.showCampaigns">
        <label>Campaign</label>
        <select name="crm_campaign_id">
            <option value="">No campaign</option>
            <template v-for="(item1, index1) in model.campaignsRows" :key="index1"><option :value="item1.crm_campaign_id" :selected="item1.selected2">{{ item1.name2 }}</option></template>
        </select>
        <template v-if="model.showCrmCampaignId"><div class="error">{{ model.crm_campaign_id }}</div></template>
    </template>

    <label>Score (0 to 100)</label>
    <input name="score" type="number" min="0" max="100" :value="model.score" inputmode="numeric">
    <template v-if="model.showScore"><div class="error">{{ model.score2 }}</div></template>

    <template v-if="model.showExists">

        <label>Status *</label>
        <select name="status">
            <template v-for="(item1, index1) in model.nextStatusesRows" :key="index1"><option :value="item1.st" :selected="item1.selected3">{{ item1.st2 }}</option></template>
        </select>
        <template v-if="model.showStatus"><div class="error">{{ model.status }}</div></template>
    </template>

    <template v-if="model.showIsNotEmpty">
        <label>Owner</label>
        <select name="owner_id">
            <template v-for="(item1, index1) in model.formOwnersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected4">{{ item1.full_name }}</option></template>
        </select>
        <template v-if="model.showOwnerId"><div class="error">{{ model.owner_id }}</div></template>
    </template>
</template>
