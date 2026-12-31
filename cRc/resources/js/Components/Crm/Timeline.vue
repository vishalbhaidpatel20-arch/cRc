<script setup>
import { computed, ref } from 'vue';

const props = defineProps({ rows: { type: Array, required: true }, empty: { type: String, default: 'No timeline activity yet.' } });
const filterOpen = ref(false);
const selectedKind = ref('all');
const kinds = computed(() => [...new Set(props.rows.map(row => row.kind).filter(Boolean))]);
const visibleRows = computed(() => selectedKind.value === 'all' ? props.rows : props.rows.filter(row => row.kind === selectedKind.value));
const sortedRows = computed(() => [...visibleRows.value].sort((a, b) => (Number(b.sortKey) || 0) - (Number(a.sortKey) || 0)));
const groups = computed(() => {
    const result = [];
    const byDate = new Map();
    sortedRows.value.forEach((row, index) => {
        const date = row.dateLabel || 'Date not set';
        if (!byDate.has(date)) {
            const group = { date, rows: [] };
            byDate.set(date, group);
            result.push(group);
        }
        byDate.get(date).rows.push({ ...row, key: row.id ?? index });
    });
    return result;
});
</script>

<template>
    <section class="crm-timeline" aria-label="Timeline history">
        <header class="crm-timeline-heading">
            <h4>Timeline history</h4>
            <div class="crm-timeline-tools">
                <select v-if="filterOpen" v-model="selectedKind" aria-label="Filter timeline by activity type">
                    <option value="all">All activities</option><option v-for="kind in kinds" :key="kind" :value="kind">{{ kind }}</option>
                </select>
                <button type="button" :aria-expanded="filterOpen" aria-label="Filter timeline" title="Filter timeline" @click="filterOpen = !filterOpen">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16l-6.2 7.2v5.3l-3.6 1.5v-6.8L4 5z" /></svg>
                </button>
            </div>
        </header>
        <p v-if="!visibleRows.length" class="muted">{{ empty }}</p>
        <section v-for="group in groups" :key="group.date" class="crm-timeline-day">
            <div class="crm-timeline-date">{{ group.date }}</div>
            <ol>
                <li v-for="row in group.rows" :key="row.key">
                    <time>{{ row.timeLabel || '' }}</time>
                    <span class="crm-timeline-marker" aria-hidden="true">{{ row.marker || '•' }}</span>
                    <div class="crm-timeline-entry">
                        <div class="crm-timeline-title"><a v-if="row.url" :href="row.url">{{ row.title || row.kind || 'Activity' }}</a><strong v-else>{{ row.title || row.kind || 'Activity' }}</strong><span v-if="row.status" class="crm-timeline-status">{{ row.status }}</span></div>
                        <p v-if="row.body">{{ row.body }}</p>
                        <small v-if="row.owner">by {{ row.owner }}</small>
                    </div>
                </li>
            </ol>
        </section>
    </section>
</template>

<style>
.crm-timeline{min-width:0}.crm-timeline header.crm-timeline-heading{position:static;height:auto!important;min-height:0;padding:.6rem .75rem;background:#f3f5f9!important;background-image:none!important;color:#26313c!important;display:flex;align-items:center;justify-content:space-between;border:1px solid #e3e6eb;border-radius:7px}.crm-timeline-heading h4{margin:0;color:#344054;font-size:.95rem}.crm-timeline-tools{display:flex;align-items:center;gap:.5rem}.crm-timeline-tools select{max-width:12rem;margin:0;padding:.35rem .55rem;border:1px solid #d7dce2;border-radius:6px;background:#fff;color:#46556b}.crm-timeline-tools button{display:grid;place-items:center;width:38px;height:36px;padding:0;border:1px solid #d7dce2;border-radius:7px;background:#fff;color:#46556b;cursor:pointer}.crm-timeline-tools button:hover,.crm-timeline-tools button[aria-expanded=true]{background:#f1f3f5}.crm-timeline-day{padding-top:1.1rem}.crm-timeline-date{display:inline-flex;min-width:145px;justify-content:center;padding:.38rem .7rem;border:1px solid #d7dce2;border-radius:6px;background:#f8f9fb;color:#46556b;font-size:.85rem}.crm-timeline-day ol{position:relative;list-style:none;margin:1rem 0 0;padding:0}.crm-timeline-day ol::before{position:absolute;top:0;bottom:1rem;left:140px;width:1px;background:#e3e6eb;content:''}.crm-timeline-day li{position:relative;display:grid;grid-template-columns:110px 32px minmax(0,1fr);align-items:start;gap:.65rem;padding:.35rem 0 1.2rem}.crm-timeline-day time{padding-top:.45rem;text-align:right;color:#66758a;font-size:.84rem}.crm-timeline-marker{z-index:1;display:grid;place-items:center;width:32px;height:32px;border:1px solid #d8dfe8;border-radius:50%;background:#fff;color:#64748b;font-size:1rem}.crm-timeline-entry{min-width:0;padding-top:.35rem;overflow-wrap:anywhere}.crm-timeline-title{display:flex;align-items:center;flex-wrap:wrap;gap:.55rem}.crm-timeline-title strong,.crm-timeline-title a{font-size:.92rem;color:#26313c;overflow-wrap:anywhere}.crm-timeline-status{color:#66758a;font-size:.8rem}.crm-timeline-entry p{margin:.35rem 0;white-space:pre-wrap;overflow-wrap:anywhere}.crm-timeline-entry small{color:#66758a}
@media(max-width:600px){.crm-timeline-day ol::before{left:21px}.crm-timeline-day li{grid-template-columns:32px minmax(0,1fr);gap:.6rem}.crm-timeline-day time{grid-column:2;grid-row:1;text-align:left;padding:0}.crm-timeline-marker{grid-column:1;grid-row:1/span 2}.crm-timeline-entry{grid-column:2;grid-row:2;padding-top:0}.crm-timeline-date{min-width:0}}
</style>
