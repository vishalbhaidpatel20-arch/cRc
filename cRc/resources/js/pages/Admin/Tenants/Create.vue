<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
import AdminTenantsFields from '../../../Components/Admin/Tenants/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card" style="max-width:640px">
        <h2>New tenant</h2>
        <PartialsFlash :model="model.flash" />
        <form method="POST" :action="model.adminTenantsStoreUrl" class="f">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <AdminTenantsFields :model="model.fields" />
            <div class="modal-foot">
                <a class="btn outline" :href="model.adminTenantsIndexUrl">Cancel</a>
                <button type="submit" class="btn">Create tenant</button>
            </div>
        </form>
    </div>
</template>
