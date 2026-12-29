<script setup>
import AdminUsersFields from '../../../Components/Admin/Users/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card f" style="max-width:520px">
        <h2 style="margin-top:0">New agent</h2>
        <form method="POST" :action="model.adminUsersStoreUrl">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <AdminUsersFields :model="model.fields" />

            <button type="submit" class="btn">Create agent</button>
            <a :href="model.adminUsersIndexUrl" style="margin-left:1rem">Cancel</a>
        </form>
    </div>
</template>
