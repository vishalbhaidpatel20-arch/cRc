<script setup>
import { computed, ref } from 'vue';
import '../../../../css/crm.css';
import CrmToggle from '../../../Components/Crm/Toggle.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import CrmDealsMini from '../../../Components/Crm/Deals/Mini.vue';
import CrmTimeline from '../../../Components/Crm/Timeline.vue';
import CrmRecordNavigation from '../../../Components/Crm/RecordNavigation.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmAccountsFields from '../../../Components/Crm/Accounts/Fields.vue';

const props = defineProps({ model: { type: Object, required: true } });
const tab = ref('overview');
const section = ref('information');
const initials = computed(() => props.model.name.split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase());
const sections = computed(() => [
    { id: 'information', label: 'Account information' },
    { id: 'deals', label: 'Deals', count: props.model.dealCount },
    { id: 'contacts', label: 'Contacts', count: props.model.contactCount },
    { id: 'open', label: 'Open activities', count: props.model.activityRows.filter(row => row.status === 'Open').length },
    { id: 'closed', label: 'Closed activities', count: props.model.activityRows.filter(row => row.status !== 'Open').length },
    { id: 'emails', label: 'Emails' },
    { id: 'members', label: 'Member accounts' },
]);
</script>

<template>
    <div class="account-record">
        <header class="account-record-header">
            <a :href="model.listUrl" aria-label="Back to accounts">←</a>
            <span class="account-record-avatar">{{ initials }}</span>
            <div class="account-record-title"><small>Account · {{ model.city || 'Company account' }}</small><h2>{{ model.name }} <span v-if="model.showIsActive" class="tag off">Inactive</span></h2><a v-if="model.website" :href="model.website" target="_blank" rel="noopener">{{ model.website }}</a></div>
            <div class="account-record-actions">
                <a v-if="model.accountEmail" class="btn outline" :href="'mailto:' + model.accountEmail">Send email</a>
                <a v-if="model.canRecord" class="btn outline" data-modal="account-edit" :href="model.crmAccountsEditUrl">Edit</a>
                <CrmToggle :model="model.toggle" />
                <CrmRecordNavigation :previous-url="model.previousAccountUrl" :next-url="model.nextAccountUrl" type="Account" />
            </div>
        </header>
        <PartialsFlash :model="model.flash" />
        <div class="account-record-body">
            <aside class="account-record-related"><h3>Related information</h3>
                <button v-for="item in sections" :key="item.id" :class="{ active: section === item.id && tab === 'overview' }" @click="tab = 'overview'; section = item.id">{{ item.label }} <span v-if="item.count">{{ item.count }}</span></button>
            </aside>
            <main class="account-record-main">
                <nav class="account-record-tabs" aria-label="Account view">
                    <button :aria-current="tab === 'overview' ? 'page' : null" @click="tab = 'overview'">Overview</button>
                    <button :aria-current="tab === 'timeline' ? 'page' : null" @click="tab = 'timeline'">Timeline <span>{{ model.activityCount }}</span></button>
                </nav>
                <section v-show="tab === 'overview'" class="account-record-overview">
                    <div class="account-record-summary">
                        <div><small>Account owner</small><strong>{{ model.owner }}</strong></div>
                        <div><small>Industry</small><strong>{{ model.industry }}</strong></div>
                        <div><small>Contacts</small><strong>{{ model.contactCount }}</strong></div>
                        <div><small>Deals</small><strong>{{ model.dealCount }}</strong></div>
                    </div>
                    <section v-show="section === 'information'" class="account-record-panel"><h3>Account information</h3><dl class="account-information"><div v-for="row in model.details.detailRows" :key="row.label"><dt>{{ row.label }}</dt><dd><span v-if="row.html" v-html="row.html"></span><span v-else>{{ row.value || '—' }}</span></dd></div></dl></section>
                    <section v-show="section === 'contacts'" class="account-record-panel"><div class="account-record-panel-title"><h3>Contacts</h3><a v-if="model.showIsActive2" class="btn outline" :href="model.crmContactsIndexUrl">+ Add contact</a></div><DataGrid data-page-size="20"><tr><th>Name</th><th>Designation</th><th>Email</th><th>Phone</th><th>Mobile</th></tr><tr v-for="contact in model.contactsRows" :key="contact.crmContactsShowUrl"><td><a :href="contact.crmContactsShowUrl">{{ contact.name }}</a></td><td>{{ contact.designation || '—' }}</td><td>{{ contact.email || '—' }}</td><td>{{ contact.phone || '—' }}</td><td>{{ contact.mobile || '—' }}</td></tr><tr v-if="!model.contactsRows.length"><td colspan="5" class="muted">No contacts yet.</td></tr></DataGrid></section>
                    <section v-show="section === 'deals'" class="account-record-panel"><div class="account-record-panel-title"><h3>Deals</h3><a v-if="model.showIsActive3" class="btn outline" :href="model.crmDealsIndexUrl">+ Add deal</a></div><CrmDealsMini :model="model.mini" /></section>
                    <section v-show="section === 'open' || section === 'closed'" class="account-record-panel"><h3>{{ section === 'open' ? 'Open activities' : 'Closed activities' }}</h3><ol class="account-timeline"><li v-for="row in model.activityRows.filter(item => section === 'open' ? item.status === 'Open' : item.status !== 'Open')" :key="row.id"><div class="account-activity-meta"><span class="pill">{{ row.kind }}</span><time>{{ row.date }}</time><span>{{ row.status }}</span></div><strong>{{ row.title }}</strong><p v-if="row.body">{{ row.body }}</p><small v-if="row.owner">{{ row.owner }}</small></li></ol></section>
                    <section v-show="section === 'emails' || section === 'members'" class="account-record-panel"><h3>{{ section === 'emails' ? 'Emails' : 'Member accounts' }}</h3><p class="muted">{{ section === 'emails' ? 'Email history will appear here when CRM email logging is connected.' : 'No member accounts yet.' }}</p></section>
                </section>
                <section v-show="tab === 'timeline'" class="account-record-panel account-history"><h3>History</h3><CrmTimeline :rows="model.activityRows" empty="No account history yet." /></section>
            </main>
        </div>
        <template v-if="model.canRecord2"><ComponentsModal :model="model.modal"><CrmAccountsFields :model="model.fields" /></ComponentsModal></template>
    </div>
</template>

<style>
main:has(.account-record){width:100%;max-width:none;min-width:0;box-sizing:border-box;margin:1rem 0;padding:0 clamp(.75rem,1.5vw,1.5rem)}
.account-record{background:#fff;border:1px solid #e3e9f5;border-radius:12px;overflow:hidden}
.account-record-header{position:static;height:auto!important;background:#fff!important;background-image:none!important;color:#26313c!important;padding:1rem;display:flex;align-items:center;gap:.8rem;border-bottom:1px solid #e3e9f5}
.account-record-header>a:first-child{font-size:1.4rem;text-decoration:none}
.account-record-avatar{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:50%;background:#eef0f2;color:#46505c;font-weight:700}
.account-record-title{min-width:0;flex:1}.account-record-title small,.account-record-summary small{display:block;color:#66758a}.account-record-title h2{margin:.15rem 0;font-size:1.15rem}.account-record-title>a{font-size:.85rem;overflow-wrap:anywhere}
.account-record-actions{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}.account-record-actions .btn{background:#fff!important;background-image:none!important;color:#26313c!important;border:1px solid #cbd2d9;box-shadow:none}
.account-record-body{display:grid;grid-template-columns:230px minmax(0,1fr);min-width:0}
.account-record-related{padding:1rem .6rem;background:#fafbfe;border-right:1px solid #e3e9f5}.account-record-related h3{font-size:.75rem;color:#66758a;margin:.2rem .5rem .8rem}
.account-record-related button{display:flex;justify-content:space-between;width:100%;padding:.65rem .5rem;border:0;border-radius:7px;background:transparent;text-align:left;color:#46556b;cursor:pointer}.account-record-related button.active{background:#e9ebee;color:#29313a;font-weight:600}
.account-record-main{min-width:0;padding:0 1rem 1rem;background:#f5f7fb;overflow:hidden}.account-record-tabs{display:flex;gap:1rem;border-bottom:1px solid #dfe5ef;margin-bottom:1rem}.account-record-tabs button{padding:.85rem .2rem;border:0;border-bottom:3px solid transparent;background:none;color:#617087}.account-record-tabs button[aria-current=page]{border-color:#59636e;color:#29313a;font-weight:600}
.account-record-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1rem;padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px}.account-record-summary>div{min-width:0;overflow-wrap:anywhere}.account-record-summary a,.account-record-summary strong{overflow-wrap:anywhere}.account-record-summary strong{display:block;margin-top:.4rem}
.account-information{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:2rem;margin:0}.account-information>div{display:grid;grid-template-columns:minmax(110px,.75fr) minmax(0,1fr);gap:.8rem;padding:.85rem 0;border-bottom:1px solid #e3e6eb}.account-information dt{color:#667085;font-size:.88rem}.account-information dd{margin:0;overflow-wrap:anywhere}.account-information dd :deep(a){color:#344054}
.account-record-panel{padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px}.account-record-panel h3{margin:0 0 .8rem}.account-record-panel-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:.7rem}.account-record-panel-title h3{margin:0}
.account-history{min-height:18rem}.account-history-toolbar{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e3e6eb;padding:.75rem 0;color:#59636e}.account-history-toolbar button{background:#fff;border:1px solid #d7dce2;border-radius:6px;padding:.3rem .55rem;color:#46505c}.account-timeline{list-style:none;padding:0;margin:1rem 0}.account-timeline li{display:grid;grid-template-columns:minmax(0,1fr);gap:.4rem;padding:.8rem 0;border-bottom:1px solid #edf0f4;overflow-wrap:anywhere}.account-activity-meta{display:flex;align-items:center;flex-wrap:wrap;gap:.4rem .65rem}.account-history-marker{color:#737d89;font-size:1.2rem}.account-timeline p{white-space:pre-wrap;overflow-wrap:anywhere;margin:0}.account-timeline time,.account-timeline small{color:#66758a}
@media(max-width:720px){.account-record-header{flex-wrap:wrap}.account-record-actions{width:100%}.account-record-body{grid-template-columns:1fr}.account-record-related{display:flex;overflow:auto;gap:.4rem;border-right:0;border-bottom:1px solid #e3e9f5}.account-record-related h3{display:none}.account-record-related button{width:auto;white-space:nowrap}.account-record-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.account-information{grid-template-columns:1fr}.account-record-main{padding:0 .5rem .5rem}}
</style>
