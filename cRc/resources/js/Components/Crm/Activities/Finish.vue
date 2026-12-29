<script setup>
import ComponentsModal from '../../../Components/Modal.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <ComponentsModal :model="model.modal">
        <label>Result *</label>
        <select name="status" required>
            <option value="done">Done</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <template v-if="model.showKind">
            <label>Call outcome</label>
            <select name="outcome">
                <option value="">—</option>
                <template v-for="(item1, index1) in model.outcomes" :key="index1"><option :value="item1.o">{{ item1.o2 }}</option></template>
            </select>
        </template>
        <label>Notes</label>
        <textarea name="notes" rows="3" maxlength="2000"></textarea>
        <input type="hidden" name="return_to" :value="model.full">
    </ComponentsModal>
</template>
