<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-for="(item1, index1) in model.fieldsRows" :key="index1">

        <label>{{ item1.label }}{{ item1.required }}</label>
        <template v-if="item1.showType">
            <select :name="item1.name" :required="item1.required2">
                <template v-if="item1.showEmpty"><option value="">{{ item1.empty }}</option></template>
                <template v-for="(item2, index2) in item1.optionsRows" :key="index2"><option :value="item2.optValue" :selected="item2.selected">{{ item2.optLabel }}</option></template>
            </select>
        </template><template v-else-if="item1.showType2">
            <textarea :name="item1.name2" :rows="item1.rows" :maxlength="item1.max" :required="item1.required3" :value="item1.value"></textarea>
        </template><template v-else>
            <input :name="item1.name3" :type="item1.type" :value="item1.value2"
                   :maxlength="item1.max2"
                   :min="item1.min"
                   :max="item1.max_value"
                   :step="item1.step"
                   :inputmode="item1.type2"
                   :required="item1.required4">
        </template>
        <template v-if="item1.showName"><div class="error">{{ item1.name4 }}</div></template>
    </template>

    <template v-if="model.showIsNotEmpty">
        <label>Owner</label>
        <select name="owner_id">
            <template v-for="(item1, index1) in model.ownersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected">{{ item1.full_name }}</option></template>
        </select>
        <template v-if="model.showOwnerId"><div class="error">{{ model.owner_id }}</div></template>
    </template>
</template>
