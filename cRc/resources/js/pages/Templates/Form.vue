<script setup>
import TemplatesFields from '../../Components/Templates/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card f" style="max-width:640px">
        <h2 style="margin-top:0">{{ model.editing }}</h2>
        <p class="muted">Placeholders you can use:
            <template v-for="(item1, index1) in model.placeholders" :key="index1"><code>{{ item1.key }}</code> ({{ item1.desc }})<template v-if="item1.showLast">, </template> </template></p>
        <form method="POST" :action="model.templatesUpdateUrl">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <template v-if="model.showEditing"> <input type="hidden" name="_method" value="PUT"> </template>

            <TemplatesFields :model="model.fields" />

            <button class="btn" type="submit">{{ model.editing2 }}</button>
            <a :href="model.templatesIndexUrl" style="margin-left:1rem">Cancel</a>
        </form>
    </div>
</template>
