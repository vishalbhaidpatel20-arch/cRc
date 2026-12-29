<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <label>Full name *</label>
    <input name="full_name" :value="model.inputFullName" required maxlength="120">
    <template v-if="model.errorFullName"><div class="error">{{ model.message }}</div></template>

    <label>Email *</label>
    <input name="email" type="email" :value="model.inputEmail" required maxlength="190">
    <template v-if="model.errorEmail"><div class="error">{{ model.message2 }}</div></template>

    <label>Phone</label>
    <input name="phone" :value="model.inputPhone" maxlength="30">
    <template v-if="model.errorPhone"><div class="error">{{ model.message3 }}</div></template>

    <label>WhatsApp number</label>
    <input name="whatsapp_no" :value="model.inputWhatsappNo" maxlength="30">
    <template v-if="model.errorWhatsappNo"><div class="error">{{ model.message4 }}</div></template>

    <label>Designation</label>
    <input name="designation" :value="model.inputDesignation" maxlength="100" placeholder="e.g. Support Executive">
    <template v-if="model.errorDesignation"><div class="error">{{ model.message5 }}</div></template>

    <label>Department</label>
    <input name="department" :value="model.inputDepartment" maxlength="100" placeholder="e.g. Customer Support">
    <template v-if="model.errorDepartment"><div class="error">{{ model.message6 }}</div></template>

    <label>Temporary password * (min 8 characters)</label>
    <input name="password" type="password" required autocomplete="new-password">
    <template v-if="model.errorPassword"><div class="error">{{ model.message7 }}</div></template>

    <label>Confirm password *</label>
    <input name="password_confirmation" type="password" required autocomplete="new-password">

    <label>Company access</label>
    <select name="all_companies">
        <option value="1" :selected="model.selected">All companies</option>
        <option value="0" :selected="model.selected2">Only selected companies</option>
    </select>
    <div style="margin:.2rem 0 .6rem">
        <template v-for="(item1, index1) in model.companiesRows" :key="index1">
            <label style="display:block;font-weight:400"><input type="checkbox" name="companies[]" :value="item1.company_id" style="width:auto;margin:0 .4rem 0 0"
                :checked="item1.checked"> {{ item1.name }}</label>
        </template>
    </div>
    <template v-if="model.errorCompanies"><div class="error">{{ model.message8 }}</div></template>
</template>
