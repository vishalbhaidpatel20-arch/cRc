<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.showEditing">
        <p class="muted">{{ model.name }} · {{ model.full_name }}</p>
    </template><template v-else>
        <label>Raised by (contact) *</label>
        <select name="contact_id" required>
            <option value="">Select a contact</option>
            <template v-for="(item1, index1) in model.contactsByCompanyRows" :key="index1">
                <optgroup :label="item1.companyName">
                    <template v-for="(item2, index2) in item1.contactsRows" :key="index2">
                        <option :value="item2.contact_id" :selected="item2.selected">{{ item2.full_name }}</option>
                    </template>
                </optgroup>
            </template>
        </select>
        <template v-if="model.errorContactId"><div class="error">{{ model.message }}</div></template>
    </template>

    <label>Title *</label>
    <input name="title" :value="model.inputTitle" required>
    <template v-if="model.errorTitle"><div class="error">{{ model.message2 }}</div></template>

    <label>Description</label>
    <textarea name="description" rows="5" :value="model.inputDescription"></textarea>

    <label>Type</label>
    <select name="topic">
        <template v-for="(item1, index1) in model.topics" :key="index1">
            <option :value="item1.t" :selected="item1.selected">{{ item1.t2 }}</option>
        </template>
    </select>

    <label>Priority</label>
    <select name="priority">
        <template v-for="(item1, index1) in model.priorities" :key="index1">
            <option :value="item1.p" :selected="item1.selected2">{{ item1.p2 }}</option>
        </template>
    </select>

    <template v-if="model.showEditing2">
        <label>Status</label>
        <select name="status">

            <template v-for="(item1, index1) in model.nextStatusesRows" :key="index1">
                <option :value="item1.s" :selected="item1.selected3">{{ item1.s2 }}</option>
            </template>
        </select>
    </template>

    <label>Due date</label>
    <input name="due_at" type="datetime-local" :value="model.formattedDate">
    <template v-if="model.errorDueAt"><div class="error">{{ model.message3 }}</div></template>

    <template v-if="model.showIsAdmin">
        <label>Assign to</label>
        <select name="assigned_to">
            <option value="">Unassigned</option>
            <template v-for="(item1, index1) in model.agentsRows" :key="index1">
                <option :value="item1.user_id" :selected="item1.selected4">{{ item1.full_name }}</option>
            </template>
        </select>
        <template v-if="model.errorAssignedTo"><div class="error">{{ model.message4 }}</div></template>
    </template><template v-else-if="model.showEditing3">
        <p class="muted">As an agent, this ticket will be assigned to you.</p>
    </template>
</template>
