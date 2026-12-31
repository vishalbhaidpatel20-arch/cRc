<script setup>
import { computed, ref } from 'vue';
import RecordSections from '../../RecordSections.vue';
import CrmTimeline from '../Timeline.vue';
const props = defineProps({ model: { type: Object, required: true }, expanded: Boolean });
const tab = ref('overview');
const activeSection = ref('information');
const sections = computed(() => [
    { id: 'information', label: 'Lead information' },
    { id: 'notes', label: 'Notes', rows: props.model.activitiesRows.filter(row => row.type === 'note') },
    { id: 'open-work', label: 'Open activities', rows: props.model.activitiesRows.filter(row => row.status === 'open') },
    { id: 'closed-work', label: 'Closed activities', rows: props.model.activitiesRows.filter(row => row.status !== 'open' && row.type !== 'note' && row.type !== 'email') },
    { id: 'emails', label: 'Emails', rows: props.model.activitiesRows.filter(row => row.type === 'email') },
    { id: 'meetings', label: 'Meetings', rows: props.model.activitiesRows.filter(row => row.type === 'meeting') },
    { id: 'campaign', label: 'Campaign' },
]);
const sidebarSections = computed(() => sections.value.map(({ id, label, rows }) => ({ id, label, count: rows?.length })));
const initials = computed(() => props.model.name.split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase());
function showSection(id) {
    tab.value = 'overview';
    activeSection.value = id;
}
</script>

<template>
    <div class="lead-record" :class="{ 'status-section-expanded': expanded }">
        <header class="lead-record-header">
            <div class="lead-record-identity">
                <a :href="model.listUrl" class="lead-back" aria-label="Back to leads">←</a>
                <span class="lead-initials" aria-hidden="true">{{ initials }}</span>
                <div><small>Lead · {{ model.company_name }}</small><slot name="heading" /></div>
            </div>
            <div class="lead-record-actions"><slot name="actions" /></div>
        </header>
        <div v-if="$slots.notice" class="lead-record-notice"><slot name="notice" /></div>
        <div class="lead-record-body">
            <RecordSections label="Lead sections" :sections="sidebarSections"
                :active="tab === 'overview' ? activeSection : undefined" @select="showSection" />
            <div class="lead-record-content">
                <div class="lead-record-tabs" role="tablist" aria-label="Lead view">
                    <button id="lead-overview-tab" type="button" role="tab" aria-controls="lead-overview"
                        :aria-selected="tab === 'overview'" @click="tab = 'overview'">Overview</button>
                    <button id="lead-timeline-tab" type="button" role="tab" aria-controls="lead-timeline"
                        :aria-selected="tab === 'timeline'" @click="tab = 'timeline'">Timeline <span>{{ model.activitiesRows.length }}</span></button>
                </div>
                <section v-show="tab === 'overview'" id="lead-overview" role="tabpanel" aria-labelledby="lead-overview-tab">
                    <div class="lead-summary">
                        <div><small>Lead owner</small><strong>{{ model.full_name || '—' }}</strong></div>
                        <div><small>Email</small><a v-if="model.showEmail" :href="'mailto:' + model.email">{{ model.email }}</a><span v-else>—</span></div>
                        <div><small>Phone</small><a v-if="model.showPhone" :href="'tel:' + model.phone">{{ model.phone }}</a><span v-else>—</span></div>
                        <div><small>Lead status</small><span :class="'pill lead-' + model.status">{{ model.showIsConverted ? 'Converted' : model.status2 }}</span></div>
                    </div>
                    <section v-show="activeSection === 'information'" class="lead-panel" data-region="details">
                        <h3>Lead information</h3>
                        <dl class="lead-information">
                            <div><dt>Lead name</dt><dd>{{ model.name }}</dd></div>
                            <div><dt>Company</dt><dd>{{ model.company_name }}</dd></div>
                            <div><dt>Lead owner</dt><dd>{{ model.full_name || '—' }}</dd></div>
                            <div><dt>Lead status</dt><dd>{{ model.showIsConverted ? 'Converted' : model.status2 }}</dd></div>
                            <div><dt>Email</dt><dd><a v-if="model.showEmail" :href="'mailto:' + model.email">{{ model.email }}</a><span v-else>—</span></dd></div>
                            <div><dt>Phone</dt><dd><a v-if="model.showPhone" :href="'tel:' + model.phone">{{ model.phone }}</a><span v-else>—</span></dd></div>
                            <div><dt>Lead source</dt><dd>{{ model.name5 }}</dd></div>
                            <div><dt>Score</dt><dd>{{ model.score }} / 100</dd></div>
                            <div><dt>Added</dt><dd>{{ model.formattedDate2 }}</dd></div>
                            <div><dt>Availability</dt><dd>{{ model.showIsActive ? 'Inactive' : 'Active' }}</dd></div>
                            <div><dt>Campaign</dt><dd><a v-if="model.showCampaign" :href="model.crmCampaignsShowUrl">{{ model.name6 }}</a><span v-else>—</span></dd></div>
                            <div v-if="model.showIsConverted2"><dt>Converted</dt><dd>{{ model.formattedDate }}</dd></div>
                            <div v-if="model.showConvertedAccount"><dt>Account</dt><dd><a :href="model.crmAccountsShowUrl">{{ model.name2 }}</a></dd></div>
                            <div v-if="model.showConvertedContact"><dt>Contact</dt><dd><a :href="model.crmContactsShowUrl">{{ model.name3 }}</a></dd></div>
                            <div v-if="model.showConvertedDeal"><dt>Deal</dt><dd><a :href="model.crmDealsShowUrl">{{ model.name4 }}</a></dd></div>
                        </dl>
                    </section>
                    <template v-for="section in sections.filter(item => item.rows)" :key="section.id">
                        <section v-show="activeSection === section.id" class="lead-panel">
                            <div class="lead-panel-heading"><h3>{{ section.label }}</h3>
                                <a v-if="model.showCanLog" :href="model.crmLeadsShowUrl + '#log'" data-modal="activity-modal">+ Log activity</a>
                            </div>
                            <p v-if="!section.rows.length" class="muted">No {{ section.label.toLowerCase() }} yet.</p>
                            <ol v-else class="lead-timeline">
                                <li v-for="row in section.rows" :key="row.id">
                                    <div class="lead-entry-meta"><span class="pill">{{ row.kind }}</span><time>{{ row.formattedDate }}</time><span>{{ row.statusLabel }}</span></div>
                                    <a v-if="row.url" :href="row.url">{{ row.title || row.kind }}</a>
                                    <strong v-else-if="row.title">{{ row.title }}</strong>
                                    <p>{{ row.body }}</p><small>{{ row.full_name }}</small>
                                </li>
                            </ol>
                        </section>
                    </template>
                    <section v-show="activeSection === 'campaign'" class="lead-panel">
                        <h3>Campaign</h3>
                        <a v-if="model.showCampaign" :href="model.crmCampaignsShowUrl">{{ model.name6 }}</a>
                        <p v-else class="muted">This lead has no linked campaign.</p>
                    </section>
                </section>
                <section v-show="tab === 'timeline'" id="lead-timeline" class="lead-panel" role="tabpanel"
                    aria-labelledby="lead-timeline-tab" data-region="activities">
                    <div class="lead-panel-heading"><h3>Activity timeline</h3>
                        <a v-if="model.showCanLog" id="log" :href="model.crmLeadsShowUrl + '#log'" data-modal="activity-modal">+ Log activity</a>
                    </div>
                    <p v-if="model.showIsEmpty" class="muted">Log at least one activity before this lead can be marked as lost.</p>
                    <CrmTimeline :rows="model.activitiesRows" empty="No activities yet." />
                </section>
            </div>
        </div>
    </div>
</template>

<style>
main:has(.lead-record) .crm-cards{margin-bottom:.4rem}
main:has(.lead-record) .crm-card{padding:.65rem .85rem}
main:has(.lead-record){max-width:none}
.lead-record{background:#fff;border:1px solid #e3e9f5;border-radius:14px;overflow:hidden}
.lead-record-header{position:static;height:auto!important;background:#fff!important;background-image:none!important;color:#26313c!important;padding:1rem;display:flex;flex-wrap:wrap;align-items:center;gap:1rem;border-bottom:1px solid #e3e9f5}
.lead-record-header a:not(.btn){color:inherit}
.lead-record-notice{padding:.65rem 1rem;border-bottom:1px solid #e3e6eb;background:#f8f9fa;color:#56616d;font-size:.9rem;line-height:1.45}
.lead-record-header :deep(.ticket-expand),.lead-record-header :deep(.status-expand-button){color:#26313c;background:#fff;border:1px solid #cbd2d9;box-shadow:none}
.lead-record-header :deep(.btn){background:#fff!important;background-image:none!important;color:#26313c!important;border:1px solid #cbd2d9;box-shadow:none}
.lead-record-header :deep(.btn:hover){background:#f1f3f5!important;color:#17212b!important}
.lead-record-identity{display:flex;align-items:center;gap:.75rem;min-width:0;flex:1}
.lead-record-identity>div{min-width:0}
.lead-record-identity h2{font-size:1.2rem;overflow-wrap:anywhere}
.lead-record-identity small{display:block;color:#66758a;margin-bottom:.25rem}
.lead-initials{display:grid;place-items:center;width:44px;height:44px;flex-shrink:0;border-radius:50%;background:#eef0f2;color:#46505c;font-weight:700}
.lead-back{font-size:1.3rem;text-decoration:none}
.lead-record-actions{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center}
.lead-owner-form{display:flex;align-items:center;gap:.35rem;margin:0}
.lead-owner-form label{font-size:.8rem;color:#56616d}
.lead-owner-form select{max-width:10rem;padding:.4rem;border:1px solid #cbd2d9;border-radius:7px;background:#fff;color:#26313c}
.lead-record-actions :deep(.status-expand-controls){margin-left:0}
.lead-record-actions :deep(.status-expand-button){color:#344054;background:#fff;border:1px solid #cbd2d9}
.lead-record-actions :deep(.status-expand-button:hover){background:#f1f3f5}
.lead-record-actions :deep(.btn:not(.outline)){background:#344054!important;color:#fff!important;border-color:#344054}
.lead-record-actions :deep(.btn:not(.outline):hover){background:#202a35!important}
.lead-record-body{display:grid;grid-template-columns:185px minmax(0,1fr)}





.lead-record-content{min-width:0;background:#f5f7fb;padding:0 1rem 1rem}
.lead-record-tabs{display:flex;gap:1rem;border-bottom:1px solid #dfe5ef;margin-bottom:1rem}
.lead-record-tabs button{background:none;border:0;border-bottom:3px solid transparent;padding:.85rem .2rem;color:#617087;cursor:pointer}
.lead-record-tabs button[aria-selected=true]{color:#29313a;border-color:#59636e;font-weight:600}
.lead-record-tabs span{font-size:.75rem;margin-left:.3rem}
.lead-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px;margin-bottom:1rem;overflow-wrap:anywhere}
.lead-summary>div{min-width:0;overflow-wrap:anywhere}.lead-summary a,.lead-summary strong{overflow-wrap:anywhere}
.lead-summary small{display:block;color:#66758a;margin-bottom:.45rem}
.lead-summary strong{font-size:.9rem}
.lead-panel{padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px}
.lead-panel h3{margin:0 0 1rem;font-size:.95rem}
.lead-panel-heading{display:flex;justify-content:space-between;gap:1rem}
.lead-information{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:2rem;margin:0}
.lead-information>div{display:grid;grid-template-columns:minmax(95px,.7fr) minmax(0,1fr);gap:.8rem;padding:.9rem 0;border-bottom:1px solid #eef1f6}
.lead-information dt{color:#66758a;font-size:.84rem}
.lead-information dd{margin:0;overflow-wrap:anywhere;font-size:.9rem}
.lead-timeline{list-style:none;padding:0;margin:0}
.lead-timeline li{border-left:2px solid #efd4e0;padding:0 0 1.3rem 1rem;margin-left:.3rem}
.lead-timeline p{white-space:pre-wrap;overflow-wrap:anywhere;margin:.5rem 0}
.lead-entry-meta{display:flex;flex-wrap:wrap;align-items:center;gap:.7rem;font-size:.78rem;color:#66758a;margin-bottom:.55rem}
@media(max-width:1000px){.lead-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.lead-information{grid-template-columns:1fr}}
@media(max-width:640px){.lead-record-body{grid-template-columns:1fr}.lead-record-content{padding:0 .5rem .5rem}.lead-summary{gap:.7rem;padding:.75rem}.lead-record-actions{width:100%}.lead-record-header{padding:.75rem}.lead-panel{padding:.75rem}}
</style>
