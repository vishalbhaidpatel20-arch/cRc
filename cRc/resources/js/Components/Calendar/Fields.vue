<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <input type="hidden" name="tz" :value="model.tz" data-tz>

    <label>What are you planning? *</label>
    <input name="title" :value="model.title" required maxlength="150" placeholder="For example: call the Bluewave team about the invoice fix">
    <template v-if="model.showTitle"><div class="error">{{ model.title2 }}</div></template>

    <label>For</label>
    <select name="module">
        <template v-for="(item1, index1) in model.modules" :key="index1"><option :value="item1.key" :selected="item1.selected">{{ item1.label }}</option></template>
    </select>
    <template v-if="model.showModule"><div class="error">{{ model.module }}</div></template>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div>
            <label>Date *</label>
            <input type="date" name="date" :value="model.formattedDate" required>
            <template v-if="model.showDate"><div class="error">{{ model.date }}</div></template>
        </div>
        <div>
            <label>Time</label>
            <input type="time" name="time" :value="model.formattedDate2">
            <template v-if="model.showTime"><div class="error">{{ model.time }}</div></template>
        </div>
    </div>
    <label style="display:flex;align-items:center;gap:.5rem;margin:.1rem 0 .7rem;font-weight:400">
        <input type="checkbox" name="all_day" value="1" :checked="model.checked" style="width:auto;margin:0"> All day (the reminder comes at 9:00)
    </label>

    <label>Remind me</label>
    <select name="remind_minutes">
        <option value="" :selected="model.selected">No reminder</option>
        <template v-for="(item1, index1) in model.remindersRows" :key="index1">
            <option :value="item1.m" :selected="item1.selected2">{{ item1.m2 }}</option>
        </template>
    </select>
    <template v-if="model.showRemindMinutes"><div class="error">{{ model.remind_minutes }}</div></template>

    <label>Notes</label>
    <textarea name="notes" rows="3" maxlength="2000" placeholder="Anything you want to remember (optional)" :value="model.notes"></textarea>
    <template v-if="model.showNotes"><div class="error">{{ model.notes2 }}</div></template>
</template>
