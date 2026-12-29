<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <label :for="(model.marker ?? '') + '-topic'">Topic</label>
    <select :id="(model.marker2 ?? '') + '-topic'" name="topic">
        <template v-for="(item1, index1) in model.topics" :key="index1">
            <option :value="item1.tp" :selected="item1.selected">{{ item1.tp2 }}</option>
        </template>
    </select>
    <template v-if="model.showIsNotEmpty">
        <label :for="(model.marker3 ?? '') + '-ticket'">About ticket (optional)</label>
        <select :id="(model.marker4 ?? '') + '-ticket'" name="ticket_id">
            <option value="">No ticket</option>
            <template v-for="(item1, index1) in model.linkableTicketsRows" :key="index1">
                <option :value="item1.ticket_id" :selected="item1.selected2">{{ item1.ticket_no }}: {{ item1.title }}</option>
            </template>
        </select>
        <template v-if="model.showInputModal"><template v-if="model.errorTicketId"><div class="error">{{ model.message }}</div></template> </template>
    </template>
</template>
