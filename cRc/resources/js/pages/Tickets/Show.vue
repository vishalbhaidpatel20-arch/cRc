<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import RecordNavigation from '../../Components/Crm/RecordNavigation.vue';
import RecordSections from '../../Components/RecordSections.vue';
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsConversationPanel from '../../Components/ConversationPanel.vue';
import PartialsConversationList from '../../Components/ConversationList.vue';
import ComponentsModal from '../../Components/Modal.vue';
import TicketsFields from '../../Components/Tickets/Fields.vue';
const props = defineProps({ model: { type: Object, required: true } });
const sections = [
    { id: 'ticket-information', label: 'Ticket information' },
    { id: 'log-conversation', label: 'Log a conversation' },
    { id: 'ticket-assignment', label: 'Assignment history', count: props.model.historyRows.length },
    { id: 'conversations', label: 'Conversation history', count: props.model.count },
];
const log = props.model.conversationPanel;
const logHasErrors = log.errorContactId || log.errorTicketStatus || log.errorSummary || log.errorInteractionAt
    || log.topicRows.some(row => row.errorF);
const initialSection = props.model.errorAssignedTo ? 'ticket-assignment' : logHasErrors ? 'log-conversation' : 'ticket-information';
const active = ref(initialSection);
const overview = ref('ticket-information');

function selectSection(id) {
    active.value = id;
    if (id !== 'conversations') overview.value = id;
}

function openSection(id) {
    selectSection(id);
    window.history.replaceState(window.history.state, '', '#' + id);
}

function readFragment() {
    const id = window.location.hash.slice(1);
    selectSection(sections.some(section => section.id === id) ? id : initialSection);
}

onMounted(() => {
    if (initialSection === 'ticket-information') readFragment();
    window.addEventListener('hashchange', readFragment);
});
onBeforeUnmount(() => window.removeEventListener('hashchange', readFragment));
</script>

<template>
    <article class="ticket-record">
        <div class="ticket-record-heading" data-region="ticket-head">
            <div>
                <h2>{{ model.ticket_no }}: {{ model.title }}</h2>
                <div class="ticket-record-tags">
                    <span :class="'tag ' + (model.priority ?? '')">{{ model.priority2 }}</span>
                    <span class="tag">{{ model.status }}</span>
                    <span class="tag">{{ model.topic }}</span>
                </div>
            </div>
            <div class="ticket-header-actions">
                <a class="btn light" id="edit-ticket-link" data-modal="ticket-edit-modal" :href="model.ticketsEditUrl">Edit</a>
                <RecordNavigation type="Ticket" :previous-url="model.previousTicketUrl" :next-url="model.nextTicketUrl" />
            </div>
        </div>
        <PartialsFlash :model="model.flash" />
        <div class="ticket-record-body">
            <RecordSections label="Related information" :sections="sections" :active="active" links @select="openSection" />
            <div class="ticket-record-content">
                <nav class="ticket-views" aria-label="Ticket view">
                    <a :href="'#' + overview" :aria-current="active !== 'conversations' ? 'page' : null" @click.prevent="openSection(overview)">Overview</a>
                    <a href="#conversations" :aria-current="active === 'conversations' ? 'page' : null" @click.prevent="openSection('conversations')">Timeline ({{ model.count }})</a>
                </nav>
                <dl v-show="active === 'ticket-information'" class="ticket-summary">
                    <div><dt>Assigned to</dt><dd v-html="model.assignee"></dd></div>
                    <div><dt>Company</dt><dd><a :href="model.companiesShowUrl">{{ model.name }}</a></dd></div>
                    <div><dt>Due</dt><dd :class="{ overdue: model.showIsOverdue }">{{ model.showIsOverdue ? model.formattedDate : model.formattedDate2 }}</dd></div>
                    <div><dt>Status</dt><dd>{{ model.status }}</dd></div>
                </dl>
                <div data-region="ticket">
                    <section v-show="active === 'ticket-information'" id="ticket-information" class="ticket-panel">
                        <h3>Ticket information</h3>
                        <dl class="ticket-facts">
                            <div id="detail-company"><dt>Company</dt><dd><a :href="model.companiesShowUrl">{{ model.name }}</a></dd></div>
                            <div id="detail-contact"><dt>Raised by</dt><dd><a :href="model.contactsShowUrl">{{ model.full_name }}</a></dd></div>
                            <div id="detail-phone"><dt>Phone</dt><dd>{{ model.phone }}</dd></div>
                            <div id="detail-email"><dt>Email</dt><dd>{{ model.email }}</dd></div>
                            <div id="detail-assignee"><dt>Assigned to</dt><dd><span v-html="model.assignee"></span></dd></div>
                            <div id="detail-due"><dt>Due</dt><dd><template v-if="model.showIsOverdue"><span class="overdue">{{ model.formattedDate }}</span></template><template v-else>{{ model.formattedDate2 }}</template></dd></div>
                            <div id="detail-created"><dt>Created</dt><dd>{{ model.formattedDate3 }}</dd></div>
                        </dl>
                        <template v-if="model.showDescription">
                            <h3>Description</h3>
                            <p style="white-space:pre-wrap">{{ model.description }}</p>
                        </template>

                    </section>
                    <section v-show="active === 'ticket-assignment'" id="ticket-assignment" class="ticket-panel">
                        <template v-if="model.showIsAdmin">
                            <h3>{{ model.assigned_to }}</h3>
                            <form method="POST" :action="model.ticketsAssignUrl" class="filters" style="margin-top:0">
                                <input type="hidden" name="_token" :value="model.csrf_token">
                                <select name="assigned_to" aria-label="Assign to agent" required>
                                    <option value="">Select an agent</option>
                                    <template v-for="(item1, index1) in model.agentsRows" :key="index1">
                                        <option :value="item1.user_id" :selected="item1.selected">{{ item1.full_name }}</option>
                                    </template>
                                </select>
                                <input name="reason" :value="model.inputReason" placeholder="Reason (optional)" aria-label="Assignment reason">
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
                    </section>
                </div>

                <div v-show="active === 'log-conversation'" data-region="log">
                    <PartialsConversationPanel :model="model.conversationPanel" />
                </div>

                <section v-show="active === 'conversations'" class="ticket-panel" data-region="conversations">
                    <div class="hist-head" id="conversations">
                        <h3>Conversation history</h3>
                        <span class="muted">{{ model.count }} {{ model.count2 }}</span>
                    </div>
                    <PartialsConversationList :model="model.conversationList" />
                </section>
            </div>
        </div>
    </article>

    <ComponentsModal :model="model.modal">
        <TicketsFields :model="model.fields" />
    </ComponentsModal>
</template>

<style>
main:has(.ticket-record){max-width:none}
.ticket-record{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;min-width:0;color:#26313c}
.ticket-record-heading,.ticket-panel{min-width:0;background:#fff;border:1px solid #e3e9f5;border-radius:12px;padding:1rem 1.25rem}
.ticket-record-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem}
.ticket-header-actions{display:flex;align-items:center;flex-wrap:wrap;gap:.45rem}
.ticket-record-heading{flex-wrap:wrap}
.ticket-record-heading h2{margin:0;overflow-wrap:anywhere}
.ticket-record-tags{display:flex;flex-wrap:wrap;gap:.35rem}
.ticket-record-tags{margin-top:.55rem}
.ticket-record-body{display:grid;grid-template-columns:minmax(0,185px) minmax(0,1fr);border:1px solid #e3e9f5;border-radius:12px;background:#f5f7fb;overflow:hidden}

.ticket-views a{display:block;margin:0;color:#46556b;text-decoration:none}

.ticket-views a:hover{text-decoration:underline}
.ticket-record-content{min-width:0;padding:0 1rem 1rem}
.ticket-views{display:flex;gap:1.2rem;border-bottom:1px solid #dfe5ef;margin-bottom:1rem}
.ticket-views a{padding:.85rem .2rem;border-bottom:3px solid transparent;border-radius:0}
.ticket-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin:0 0 1rem;padding:1rem;background:white;border:1px solid #e3e9f5;border-radius:10px;overflow-wrap:anywhere}
.ticket-summary dt{color:#627087;font-size:.85rem}
.ticket-summary dd{margin:.4rem 0 0;font-weight:600}
.ticket-views a[aria-current]{border-color:#415a80;color:#24354c;font-weight:600}
.ticket-record [id]{scroll-margin-top:5rem}
.ticket-panel h3:first-child,.ticket-panel .hist-head{margin-top:0}
.ticket-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 2rem;margin:0}
.ticket-facts>div{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);gap:.8rem;padding:.75rem 0;border-bottom:1px solid #e8edf4;overflow-wrap:anywhere}
.ticket-facts dt{color:#627087}
.ticket-facts dd{margin:0}
.ticket-record .filters input[name=reason]{flex:1;min-width:0}
.ticket-record .ticket-panel p{overflow-wrap:anywhere}
.ticket-record [data-region=log]{min-width:0}
@media(max-width:640px){
    .ticket-record-body{grid-template-columns:minmax(0,1fr)}
    
    .ticket-summary{grid-template-columns:repeat(2,minmax(0,1fr))}

    .ticket-record-content{padding:0 .5rem .5rem}
    .ticket-facts{grid-template-columns:minmax(0,1fr)}
    .ticket-record-heading,.ticket-panel{padding:1rem}
}
</style>
