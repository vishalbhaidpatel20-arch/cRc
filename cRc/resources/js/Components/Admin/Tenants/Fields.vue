<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="form-row">
        <label>
            Tenant name *
            <input name="name" :value="model.inputName" maxlength="100" required>
            <template v-if="model.errorName"> <span class="field-error">{{ model.message }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Primary admin name *
            <input name="owner_name" :value="model.inputOwnerName" maxlength="120" required>
            <template v-if="model.errorOwnerName"> <span class="field-error">{{ model.message2 }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Primary admin email / login username *
            <input name="owner_email" type="email" :value="model.inputOwnerEmail" maxlength="190" autocomplete="email" required>
            <small>This email address is the tenant admin's login username.</small>
            <template v-if="model.errorOwnerEmail"> <span class="field-error">{{ model.message3 }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Primary admin password *
            <input name="password" type="password" minlength="8" autocomplete="new-password" required>
            <small>Use at least 8 characters. The password will be stored as a hash.</small>
            <template v-if="model.errorPassword"> <span class="field-error">{{ model.message4 }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Confirm password *
            <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
            <template v-if="model.errorPasswordConfirmation"> <span class="field-error">{{ model.message5 }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Subdomain *
            <input name="subdomain" :value="model.subdomainValue" maxlength="100" placeholder="acme" required>
            <small>Enter a subdomain such as <strong>acme</strong>; tenant address: <strong>acme.{{ model.centralDomain }}</strong>.</small>
            <template v-if="model.errorSubdomain"> <span class="field-error">{{ model.message6 }}</span> </template>
        </label>
    </div>

    <div class="form-row">
        <label>
            Plan *
            <select name="plan" required>
                <option value="support" :selected="model.selected">Support Desk</option>
                <option value="crm" :selected="model.selected2">CRM Desk</option>
                <option value="complete" :selected="model.selected3">Support + CRM</option>
            </select>
            <template v-if="model.errorPlan"> <span class="field-error">{{ model.message7 }}</span> </template>
        </label>
    </div>
</template>
