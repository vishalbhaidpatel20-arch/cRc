<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.showAskKind">
        <label>Kind *</label>
        <select name="kind" required>
            <template v-for="(item1, index1) in model.plannedKinds" :key="index1"><option :value="item1.k" :selected="item1.selected">{{ item1.k2 }}</option></template>
        </select>
        <template v-if="model.showKind"><div class="error">{{ model.kind }}</div></template>
    </template>

    <label>Title *</label>
    <input name="title" :value="model.title" required maxlength="200">
    <template v-if="model.showTitle"><div class="error">{{ model.title2 }}</div></template>

    <label>Due *</label>
    <input name="due_at" type="datetime-local" :value="model.due" required>
    <template v-if="model.showDueAt"><div class="error">{{ model.due_at }}</div></template>

    <label>Duration (minutes)</label>
    <input name="duration_minutes" type="number" min="5" max="1440" :value="model.duration_minutes" inputmode="numeric">
    <template v-if="model.showDurationMinutes"><div class="error">{{ model.duration_minutes2 }}</div></template>

    <label>Reminder</label>
    <select name="remind_minutes">
        <option value="">No reminder</option>
        <template v-for="(item1, index1) in model.reminders" :key="index1"><option :value="item1.m" :selected="item1.selected2">{{ item1.label }}</option></template>
    </select>
    <template v-if="model.showRemindMinutes"><div class="error">{{ model.remind_minutes }}</div></template>

    <label>Notes</label>
    <textarea name="body" rows="3" maxlength="2000" :value="model.body"></textarea>
    <template v-if="model.showBody"><div class="error">{{ model.body2 }}</div></template>

    <template v-for="(item1, index1) in model.linksRows" :key="index1">
        <label>{{ item1.label2 }}</label>
        <select :name="item1.field">
            <option value="">None</option>
            <template v-for="(item2, index2) in item1.optionsRows" :key="index2"><option :value="item2.key" :selected="item2.selected">{{ item2.name }}</option></template>
        </select>
        <template v-if="item1.showField"><div class="error">{{ item1.field2 }}</div></template>
    </template>

    <template v-if="model.showIsNotEmpty">
        <label>For</label>
        <select name="user_id">
            <template v-for="(item1, index1) in model.formOwnersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected3">{{ item1.full_name }}</option></template>
        </select>
        <template v-if="model.showUserId"><div class="error">{{ model.user_id }}</div></template>
    </template>
    <input type="hidden" name="return_to" :value="model.full">
</template>
