<script setup>
import CompaniesFields from '../../Components/Companies/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card f" style="max-width:520px">
        <h2 style="margin-top:0">{{ model.editing }}</h2>
        <form method="POST" :action="model.companiesUpdateUrl" enctype="multipart/form-data">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <template v-if="model.showEditing"> <input type="hidden" name="_method" value="PUT"> </template>

            <template v-if="model.showEditing2"><p class="muted">Code: {{ model.company_code }}</p>
            </template><template v-else><p class="muted">The company code (CMP001, CMP002...) is generated automatically.</p></template>

            <CompaniesFields :model="model.fields" />

            <button class="btn" type="submit">{{ model.editing2 }}</button>
            <a :href="model.companiesShowUrl" style="margin-left:1rem">Cancel</a>
        </form>
    </div>
</template>
