<script setup>
import CrmLeadsFields from '../../../Components/Crm/Leads/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card f" style="max-width:560px">
        <h2 style="margin-top:0">{{ model.editing }}</h2>
        <form method="POST" :action="model.crmLeadsUpdateUrl">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <template v-if="model.showEditing"> <input type="hidden" name="_method" value="PUT"> </template>

            <CrmLeadsFields :model="model.fields" />

            <button class="btn" type="submit">{{ model.editing2 }}</button>
            <a :href="model.crmLeadsIndexUrl" style="margin-left:1rem">Cancel</a>
        </form>
    </div>
</template>
