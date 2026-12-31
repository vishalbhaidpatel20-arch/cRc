<script setup>
import { computed, ref } from 'vue';
import CrmRecordNavigation from './RecordNavigation.vue';

const props = defineProps({
    name: { type: String, required: true },
    type: { type: String, required: true },
    listUrl: { type: String, required: true },
    sections: { type: Array, required: true },
    timelineCount: { type: Number, default: 0 },
    expanded: { type: Boolean, default: false },
    previousUrl: { type: String, default: null },
    nextUrl: { type: String, default: null },
});
const tab = ref('overview');
const activeSection = ref(props.sections[0]?.id ?? 'information');
const initials = computed(() => props.name.split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase());
</script>

<template>
    <article class="crm-record-page" :class="{ 'status-section-expanded': expanded }">
        <header class="crm-record-header">
            <div class="crm-record-identity">
                <a :href="listUrl" aria-label="Back to list">←</a>
                <span class="crm-record-avatar" aria-hidden="true">{{ initials }}</span>
                <div class="crm-record-title"><small>{{ type }}</small><slot name="heading"><h2>{{ name }}</h2></slot></div>
            </div>
            <div class="crm-record-controls">
                <div class="crm-record-actions"><slot name="actions" /></div>
                <CrmRecordNavigation :previous-url="previousUrl" :next-url="nextUrl" :type="type" />
            </div>
        </header>
        <slot name="notice" />
        <div class="crm-record-body">
            <aside class="crm-record-related" aria-label="Related information">
                <h3>Related information</h3>
                <button v-for="section in sections" :key="section.id" type="button"
                    :class="{ active: tab === 'overview' && activeSection === section.id }"
                    @click="tab = 'overview'; activeSection = section.id">
                    {{ section.label }} <span v-if="section.count !== undefined">{{ section.count }}</span>
                </button>
            </aside>
            <main class="crm-record-main">
                <nav class="crm-record-tabs" aria-label="Record view">
                    <button :aria-current="tab === 'overview' ? 'page' : null" @click="tab = 'overview'">Overview</button>
                    <button v-if="$slots.timeline" :aria-current="tab === 'timeline' ? 'page' : null" @click="tab = 'timeline'">Timeline <span>{{ timelineCount }}</span></button>
                </nav>
                <section v-show="tab === 'overview'" class="crm-record-overview">
                    <slot name="summary" />
                    <section v-for="section in sections" :key="section.id" v-show="activeSection === section.id" class="crm-record-panel">
                        <slot :name="section.id" />
                    </section>
                </section>
                <section v-if="$slots.timeline" v-show="tab === 'timeline'" class="crm-record-panel crm-record-timeline">
                    <h3>History</h3><slot name="timeline" />
                </section>
            </main>
        </div>
    </article>
</template>

<style>
main:has(.crm-record-page){max-width:none}
.crm-record-page{overflow:hidden;background:#fff;border:1px solid #e3e9f5;border-radius:12px}
.crm-record-page header.crm-record-header{position:static;height:auto!important;min-height:80px;padding:1rem;background:#fff!important;background-image:none!important;color:#26313c!important;border-bottom:1px solid #e3e9f5;display:flex;align-items:center;justify-content:space-between;gap:1rem}
.crm-record-identity{display:flex;align-items:center;gap:.8rem;min-width:0}.crm-record-identity>a{font-size:1.4rem;text-decoration:none}.crm-record-avatar{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:50%;background:#eef0f2;color:#46505c;font-weight:700}.crm-record-title{min-width:0}.crm-record-title small{display:block;color:#66758a}.crm-record-title h2{margin:.1rem 0;font-size:1.15rem}.crm-record-controls{display:flex;align-items:center;justify-content:flex-end;gap:.5rem;min-width:0}.crm-record-actions{display:flex;align-items:center;justify-content:flex-end;gap:.4rem;flex-wrap:wrap}.crm-record-actions .status-expand-controls{margin-left:0}.crm-record-actions .btn{background:#fff!important;background-image:none!important;color:#26313c!important;border:1px solid #cbd2d9;box-shadow:none}
.crm-record-body{display:grid;grid-template-columns:230px minmax(0,1fr)}.crm-record-related{padding:1rem .6rem;background:#fafbfe;border-right:1px solid #e3e9f5}.crm-record-related h3{margin:.2rem .5rem .8rem;color:#66758a;font-size:.75rem}.crm-record-related button{display:flex;justify-content:space-between;width:100%;padding:.65rem .5rem;border:0;border-radius:7px;background:transparent;text-align:left;color:#46556b;cursor:pointer}.crm-record-related button.active{background:#e9ebee;color:#29313a;font-weight:600}
.crm-record-main{min-width:0;padding:0 1rem 1rem;background:#f5f7fb}.crm-record-tabs{display:flex;gap:1rem;margin-bottom:1rem;border-bottom:1px solid #dfe5ef}.crm-record-tabs button{padding:.85rem .2rem;border:0;border-bottom:3px solid transparent;background:none;color:#617087}.crm-record-tabs button[aria-current=page]{border-color:#59636e;color:#29313a;font-weight:600}.crm-record-panel{padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px}.crm-record-panel h3{margin:0 0 .8rem}.crm-record-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1rem;padding:1rem;background:#fff;border:1px solid #e3e9f5;border-radius:10px}.crm-record-summary>div{min-width:0;overflow-wrap:anywhere}.crm-record-summary a,.crm-record-summary strong{overflow-wrap:anywhere}.crm-record-summary small{display:block;margin-bottom:.35rem;color:#66758a}.crm-record-summary strong{display:block}.crm-record-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:2rem;margin:0}.crm-record-info>div{display:grid;grid-template-columns:minmax(100px,.75fr) minmax(0,1fr);gap:.8rem;padding:.85rem 0;border-bottom:1px solid #e3e6eb}.crm-record-info dt{color:#667085;font-size:.88rem}.crm-record-info dd{margin:0;overflow-wrap:anywhere}.crm-record-page .card{margin:0;padding:0;border:0;box-shadow:none}.crm-record-page .crm-head{margin:0 0 .8rem;padding:0;border:0;background:none}.crm-record-timeline .card{padding:0}
@media(max-width:760px){.crm-record-page header.crm-record-header{align-items:flex-start;flex-wrap:wrap}.crm-record-controls{width:100%;justify-content:space-between}.crm-record-actions{flex:1;justify-content:flex-start}.crm-record-body{grid-template-columns:1fr}.crm-record-related{display:flex;gap:.4rem;overflow:auto;border-right:0;border-bottom:1px solid #e3e9f5}.crm-record-related h3{display:none}.crm-record-related button{width:auto;white-space:nowrap}.crm-record-main{padding:0 .5rem .5rem}.crm-record-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.crm-record-info{grid-template-columns:1fr}.crm-record-panel{padding:.75rem}}
</style>
