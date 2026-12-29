<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <label>Name *</label>
    <input name="name" :value="model.name" required maxlength="120">
    <template v-if="model.showName"><div class="error">{{ model.name2 }}</div></template>

    <label>Channel *</label>
    <select name="channel">
        <template v-for="(item1, index1) in model.channels" :key="index1"><option :value="item1.ch" :selected="item1.selected">{{ item1.ch2 }}</option></template>
    </select>
    <template v-if="model.showChannel"><div class="error">{{ model.channel }}</div></template>

    <label>Category</label>
    <select name="category">
        <template v-for="(item1, index1) in model.categories" :key="index1"><option :value="item1.c" :selected="item1.selected2">{{ item1.c2 }}</option></template>
    </select>

    <label>Subject (email only)</label>
    <input name="subject" :value="model.subject" maxlength="200">
    <template v-if="model.showSubject"><div class="error">{{ model.subject2 }}</div></template>

    <label>Message *</label>
    <textarea name="body" rows="7" required maxlength="5000" :value="model.body"></textarea>
    <template v-if="model.showBody"><div class="error">{{ model.body2 }}</div></template>
</template>
