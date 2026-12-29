<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card" style="max-width:640px">
        <h2>Configure domain for {{ model.name }}</h2>
        <PartialsFlash :model="model.flash" />
        <p class="muted">The domain is stored in the central <code>domains</code> table and selects this tenant's database for application requests.</p>
        <form method="POST" :action="model.adminTenantsDomainUpdateUrl" class="f">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <input type="hidden" name="_method" value="PUT">
            <div class="form-row">
                <label>
                    Tenant subdomain *
                    <input name="subdomain" :value="model.inputSubdomain" maxlength="100" placeholder="acme" required>
                    <small>Tenant address: <strong>{{ model.inputSubdomain2 }}.{{ model.centralDomain }}</strong></small>
                    <template v-if="model.errorSubdomain"> <span class="field-error">{{ model.message }}</span> </template>
                </label>
            </div>
            <div class="modal-foot">
                <a class="btn outline" :href="model.adminTenantsIndexUrl">Cancel</a>
                <button type="submit" class="btn">Save domain</button>
            </div>
        </form>
    </div>
</template>
