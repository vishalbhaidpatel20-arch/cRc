<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsConversationPanel from '../../Components/ConversationPanel.vue';
import PartialsConversationList from '../../Components/ConversationList.vue';
import ComponentsModal from '../../Components/Modal.vue';
import TicketsFields from '../../Components/Tickets/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center" data-region="ticket-head">
            <h2 style="margin:0">{{ model.ticket_no }}: {{ model.title }}</h2>
            <a class="btn light" id="edit-ticket-link" data-modal="ticket-edit-modal" :href="model.ticketsEditUrl">Edit</a>
        </div>
        <PartialsFlash :model="model.flash" />

        <div data-region="ticket">
        <p>
            <span :class="'tag ' + (model.priority ?? '')">{{ model.priority2 }}</span>
            <span class="tag">{{ model.status }}</span>
            <span class="tag">{{ model.topic }}</span>
        </p>

        <div style="max-width:820px">
            <DataGrid data-page-size="7">
                <tr><th data-nosort>Detail</th><th data-nosort data-flex="4">Value</th></tr>
                <tr id="detail-company"><td class="muted">Company</td><td><a :href="model.companiesShowUrl">{{ model.name }}</a></td></tr>
                <tr id="detail-contact"><td class="muted">Raised by</td><td><a :href="model.contactsShowUrl">{{ model.full_name }}</a></td></tr>
                <tr id="detail-phone"><td class="muted">Phone</td><td>{{ model.phone }}</td></tr>
                <tr id="detail-email"><td class="muted">Email</td><td>{{ model.email }}</td></tr>
                <tr id="detail-assignee"><td class="muted">Assigned to</td><td><span v-html="model.assignee"></span></td></tr>
                <tr id="detail-due"><td class="muted">Due</td><td><template v-if="model.showIsOverdue"><span class="overdue">{{ model.formattedDate }}</span></template><template v-else>{{ model.formattedDate2 }}</template></td></tr>
                <tr id="detail-created"><td class="muted">Created</td><td>{{ model.formattedDate3 }}</td></tr>
            </DataGrid>
        </div>

        <template v-if="model.showDescription">
            <h3>Description</h3>
            <p style="white-space:pre-wrap">{{ model.description }}</p>
        </template>

        <template v-if="model.showIsAdmin">
            <h3>{{ model.assigned_to }}</h3>
            <form method="POST" :action="model.ticketsAssignUrl" class="filters" style="margin-top:0">
                <input type="hidden" name="_token" :value="model.csrf_token">
                <select name="assigned_to" required>
                    <option value="">Select an agent</option>
                    <template v-for="(item1, index1) in model.agentsRows" :key="index1">
                        <option :value="item1.user_id" :selected="item1.selected">{{ item1.full_name }}</option>
                    </template>
                </select>
                <input name="reason" :value="model.inputReason" placeholder="Reason (optional)" style="flex:1;min-width:200px">
                <button class="btn" type="submit">{{ model.assigned_to2 }}</button>
            </form>
            <template v-if="model.errorAssignedTo"><div class="error">{{ model.message }}</div></template>
        </template>

        <h3>Assignment history</h3>
        <DataGrid data-page-size="5">
            <tr><th>When</th><th>From</th><th>To</th><th>By</th><th>Reason</th></tr>
            <template v-if="model.historyRows.length"><template v-for="(item1, index1) in model.historyRows" :key="index1">
                <tr>
                    <td>{{ item1.formattedDate }}</td>
                    <td>{{ item1.full_name2 }}</td>
                    <td>{{ item1.full_name3 }}</td>
                    <td>{{ item1.full_name4 }}</td>
                    <td class="muted">{{ item1.reason }}</td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="5" class="muted">Never assigned.</td></tr>
            </template>
        </DataGrid>
        </div>

        <div data-region="log">
        <PartialsConversationPanel :model="model.conversationPanel" />
        </div>

        <div data-region="conversations">
        <div class="hist-head" id="conversations">
            <h3>Conversation history</h3>
            <span class="muted">{{ model.count }} {{ model.count2 }}</span>
        </div>
        <PartialsConversationList :model="model.conversationList" />
        </div>
    </div>

    <ComponentsModal :model="model.modal">
        <TicketsFields :model="model.fields" />
    </ComponentsModal>
</template>
