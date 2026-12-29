<script setup>
import PartialsStatusCards from '../../Components/StatusCards.vue';
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsPager from '../../Components/Pager.vue';
import ComponentsModal from '../../Components/Modal.vue';
import TicketsFields from '../../Components/Tickets/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <PartialsStatusCards :model="model.statusCards" />
    <div class="card">
        <h2 style="margin:0">{{ model.isAdmin }}</h2>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <template v-if="model.showStatus"><input type="hidden" name="status" :value="model.status"></template>
            <input name="q" :value="model.q" placeholder="Search" title="Search ticket no, title, description" autocomplete="off">
            <select name="priority">
                <option value="">Any priority</option>
                <template v-for="(item1, index1) in model.priorities" :key="index1">
                    <option :value="item1.p" :selected="item1.selected">{{ item1.p2 }}</option>
                </template>
            </select>
            <select name="company_id">
                <option value="">All companies</option>
                <template v-for="(item1, index1) in model.companiesRows" :key="index1">
                    <option :value="item1.company_id" :selected="item1.selected2">{{ item1.name }}</option>
                </template>
            </select>
            <template v-if="model.showIsAdmin">
                <select name="assigned">
                    <option value="">Anyone</option>
                    <option value="unassigned" :selected="model.selected">Unassigned</option>
                    <template v-for="(item1, index1) in model.agentsRows" :key="index1">
                        <option :value="item1.user_id" :selected="item1.selected3">{{ item1.full_name }}</option>
                    </template>
                </select>
            </template>
            <label style="align-self:center"><input type="checkbox" name="overdue" value="1" :checked="model.checked"> Overdue only</label>

            <a class="btn" id="new-ticket-link" data-modal="ticket-modal" :href="model.ticketsCreateUrl" style="margin-left:auto;align-self:center">+ New ticket</a>
        </form>

    <div data-region="results">
        <DataGrid>
            <tr><th>No</th><th>Title</th><th>Company / contact</th><th>Type</th><th>Priority</th><th>Status</th>
                <template v-if="model.showIsAdmin2"><th>Assigned to</th></template><th>Due</th></tr>
            <template v-if="model.ticketsRows.length"><template v-for="(item1, index1) in model.ticketsRows" :key="index1">
                <tr :class="item1.classes" :id="'ticket-' + (item1.ticket_id ?? '')">
                    <td><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a><template v-if="item1.showHighlight"> <span class="pill green">New</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td>{{ item1.title }}</td>
                    <td>{{ item1.name2 }}<br><span class="muted">{{ item1.full_name2 }}</span></td>
                    <td><span :class="'pill ' + (item1.topic ?? '')">{{ item1.topic2 }}</span></td>
                    <td><span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></td>
                    <td><span :class="'pill st-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                    <template v-if="item1.showIsAdmin"><td><span v-html="item1.assignee"></span></td></template>
                    <td :class="item1.isOverdue">{{ item1.formattedDate }}</td>
                </tr>
            </template></template><template v-else>
                <tr><td :colspan="model.isAdmin2" class="muted">No tickets found.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>
    </div>

    <ComponentsModal :model="model.modal">
        <TicketsFields :model="model.fields" />
    </ComponentsModal>
</template>
