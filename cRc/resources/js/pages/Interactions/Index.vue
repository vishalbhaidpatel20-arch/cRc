<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsChannelIcon from '../../Components/ChannelIcon.vue';
import PartialsPager from '../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <h2 style="margin:0">Conversations</h2>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search summary or contact name" autocomplete="off">
            <select name="channel">
                <option value="">Any channel</option>
                <template v-for="(item1, index1) in model.channels" :key="index1"><option :value="item1.ch" :selected="item1.selected">{{ item1.ch2 }}</option></template>
            </select>
            <select name="topic">
                <option value="">Any topic</option>
                <template v-for="(item1, index1) in model.topics" :key="index1"><option :value="item1.tp" :selected="item1.selected2">{{ item1.tp2 }}</option></template>
            </select>
            <template v-if="model.showIsAdmin">
                <select name="user_id">
                    <option value="">Any agent</option>
                    <template v-for="(item1, index1) in model.usersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected3">{{ item1.full_name }}</option></template>
                </select>
            </template>
            <label style="align-self:center"><input type="checkbox" name="mine" value="1" :checked="model.checked"> Only mine</label>
            <input type="date" name="from" :value="model.from" title="From">
            <input type="date" name="to" :value="model.to" title="To">

        </form>

    <div data-region="results">
        <DataGrid>
            <tr><th data-flex="0.6">When</th><th data-flex="1.5">Channel</th><th>Contact</th><th data-flex="3">Summary</th><th data-flex="1.4">Topic</th><th data-flex="1.6">Ticket</th><th data-flex="1.3">Ticket status</th><th>Logged by</th></tr>
            <template v-if="model.interactionsRows.length"><template v-for="(item1, index1) in model.interactionsRows" :key="index1">
                <tr :id="'interaction-' + (item1.interaction_id ?? '')">
                    <td style="white-space:nowrap" :title="item1.formattedDate">{{ item1.whenLabel }} <PartialsPinButton :model="item1.pinButton" /></td>
                    <td><span class="nw" style="display:inline-flex;align-items:center;gap:.4rem"><PartialsChannelIcon :model="item1.channelIcon" />{{ item1.channel }}, {{ item1.direction }}</span></td>
                    <td><a :href="item1.contactsShowUrl">{{ item1.full_name2 }}</a></td>
                    <td style="white-space:pre-wrap;overflow-wrap:anywhere">{{ item1.summary }}</td>
                    <td><span :class="'pill ' + (item1.topic ?? '')">{{ item1.topic2 }}</span></td>
                    <td>
                        <template v-if="item1.showTicket"><a class="pill" :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a>
                        </template><template v-else-if="item1.showTicketId"><span class="pill">another agent's ticket</span>
                        </template><template v-else><span class="muted">-</span></template>
                    </td>

                    <td>
                        <template v-if="item1.showTicket2"><span :class="'pill st-' + (item1.status ?? '')">{{ item1.status2 }}</span>
                        </template><template v-else><span class="muted">-</span></template>
                    </td>
                    <td class="muted"><span class="nw">{{ item1.full_name3 }}</span></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="9" class="muted">No conversations logged yet.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>
    </div>
</template>
