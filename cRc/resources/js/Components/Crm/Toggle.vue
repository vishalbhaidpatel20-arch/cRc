<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.canRecord">
        <form method="POST" :action="model.record" style="display:inline">
            <input type="hidden" name="_token" :value="model.csrf_token"> <input type="hidden" name="_method" value="PATCH">
            <button class="btn light" type="submit">{{ model.is_active }}</button>
        </form>
    </template>
</template>
