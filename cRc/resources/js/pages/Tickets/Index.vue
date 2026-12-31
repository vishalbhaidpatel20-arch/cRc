<script setup>
import { onMounted, ref, watch } from 'vue';
import PartialsStatusCards from '../../Components/StatusCards.vue';
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsPager from '../../Components/Pager.vue';
import ComponentsModal from '../../Components/Modal.vue';
import TicketsFields from '../../Components/Tickets/Fields.vue';
defineProps({ model: { type: Object, required: true } });
const expanded = ref(false);
const filtersOpen = ref(false);
onMounted(() => {
    try {
        expanded.value = sessionStorage.getItem('crc-tickets-expanded') === '1';
        filtersOpen.value = sessionStorage.getItem('crc-ticket-filters-open') === '1';
    } catch { /* Keep the current view when storage is unavailable. */ }
});
watch([expanded, filtersOpen], () => {
    try {
        sessionStorage.setItem('crc-tickets-expanded', expanded.value ? '1' : '0');
        sessionStorage.setItem('crc-ticket-filters-open', filtersOpen.value ? '1' : '0');
    } catch { /* Keep the current view when storage is unavailable. */ }
});
</script>

<template>
    <div hidden data-no-footer></div>
    <PartialsStatusCards v-if="!expanded" class="ticket-statuses" :model="model.statusCards" />
    <div class="card" :class="expanded ? 'tickets-expanded' : 'ticket-list'">
        <div class="ticket-heading">
            <h2 style="margin:0">{{ model.isAdmin }}</h2>
            <span id="ticket-page-size"></span>
            <button v-if="expanded" type="button" class="ticket-expand" aria-controls="ticket-filters"
                :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">Search / filters</button>
            <a v-if="expanded" class="btn" data-modal="ticket-modal" :href="model.ticketsCreateUrl">+ New ticket</a>
            <button type="button" class="ticket-expand" aria-label="Expand ticket table"
                :title="expanded ? 'Restore ticket view' : 'Expand ticket table'" :aria-pressed="expanded"
                @click="expanded = !expanded">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path :d="expanded ? 'M21 9h-6V3m0 6 6-6M3 15h6v6m0-6-6 6' : 'M15 3h6v6m0-6-7 7M9 21H3v-6m0 6 7-7'" />
                </svg>
            </button>
        </div>
        <PartialsFlash :model="model.flash" />

        <form v-show="!expanded || filtersOpen" method="GET" id="ticket-filters" class="filters">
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

            <a v-if="!expanded" class="btn" id="new-ticket-link" data-modal="ticket-modal" :href="model.ticketsCreateUrl" style="margin-left:auto;align-self:center">+ New ticket</a>
        </form>

    <div data-region="results">
        <DataGrid fill-page :expanded="expanded" size-target="#ticket-page-size">
            <tr><th>No</th><th data-flex="1.6">Title</th><th data-flex="1.4">Company / contact</th><th>Type</th><th data-flex=".8">Priority</th><th>Status</th>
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

<style scoped>
.ticket-statuses :deep(.crm-card){display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:.35rem}
.ticket-statuses :deep(.crm-card b){grid-column:1}
.ticket-statuses :deep(.ticket-metrics){grid-area:1/2/3/3;align-self:center;display:grid;grid-template-columns:auto auto;gap:0 .45rem;margin:0;font-size:.73rem;line-height:1.3;color:#52606d}
.ticket-statuses :deep(.ticket-metrics dd){margin:0;text-align:right;font-weight:650;color:#26364d;font-variant-numeric:tabular-nums}
@media(max-width:1150px){.ticket-statuses{grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr))}}
main:has([data-no-footer]) > .ticket-list{padding:.5rem}
main:has([data-no-footer]) > .ticket-list :deep(.grid-host){margin-top:.35rem}
@media(min-width:1100px){
    .ticket-list{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;column-gap:.6rem}
    .ticket-list .ticket-heading{display:contents}
    .ticket-list .ticket-heading h2{grid-area:1/1}
    .ticket-list .ticket-heading .ticket-expand{grid-area:1/3}
    .ticket-list #ticket-page-size:empty{display:none}
    main:has([data-no-footer]) > .ticket-list .filters{grid-area:1/2;margin:0;align-items:center}
    .ticket-list .filters input[name=q]{width:clamp(9rem,13vw,14rem)}
    .ticket-list .filters select{max-width:15rem}
    .ticket-list > [data-region]{grid-column:1/-1;min-width:0}
}
.ticket-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem}
.ticket-heading h2{margin-right:auto!important}
.tickets-expanded .ticket-heading{flex-wrap:wrap;justify-content:flex-end;gap:.3rem}
main:has([data-no-footer]) > .tickets-expanded{padding:.35rem}
main:has([data-no-footer]) > .tickets-expanded :deep(.grid-host){margin-top:.25rem}
:global(main:has(.tickets-expanded)){padding-inline:.35rem}
.tickets-expanded .btn{padding:.3rem .55rem}
.ticket-expand{display:grid;place-items:center;padding:.35rem;border:1px solid #c9d6ee;border-radius:7px;background:white;color:#12307a;cursor:pointer}
.ticket-expand:hover,.ticket-expand[aria-pressed=true]{background:#eef4ff}
</style>
