<script setup>
import { computed, ref } from 'vue';
import PinButton from '../../Components/PinButton.vue';
import '../../Components/progress.css';

const props = defineProps({ model: { type: Object, required: true } });
const report = computed(() => props.model);
const active = ref(null);
const metrics = [
    ['resolved', 'Resolved', 'Tickets resolved in this period'],
    ['conversations', 'Logged', 'Calls, mails and chats logged in this period'],
    ['open', 'Open', 'Open tickets right now'],
    ['overdue_tickets', 'Overdue', 'Open tickets past their due date right now'],
];
</script>

<template>
    <div class="dash-hero" data-banner>
        <div>
            <h2>Team progress</h2>
            <p class="pg-period">{{ report.period }}</p>
        </div>
        <div class="dash-actions" data-region="progress-nav">
            <form method="GET" class="filters pg-nav" style="margin:0">
                <span class="pg-tabs">
                    <a :class="{ on: report.days === 1 }" :href="report.dayUrl">Day</a>
                    <a :class="{ on: report.days === 7 }" :href="report.weekUrl">Last 7 days</a>
                </span>
                <input v-if="report.days === 7" type="hidden" name="days" value="7">
                <a class="step" :href="report.previous" title="Earlier" aria-label="Earlier">‹</a>
                <input type="date" name="date" :value="report.date" :max="report.today" aria-label="Day to check">
                <a class="step" :class="{ off: !report.next }" :href="report.next"
                    :aria-disabled="!report.next" title="Later" aria-label="Later">›</a>
                <a v-if="report.next" class="btn outline" :href="report.todayUrl">Today</a>
            </form>
        </div>
    </div>

    <div class="pg-summary" data-region="progress-cards">
        <button v-for="group in report.groups" :key="group.key" type="button" class="pg-sum"
            :class="[group.tone, { on: active === group.key }]" :data-pg-filter="group.key"
            :aria-pressed="active === group.key" :title="'Show only: ' + group.label"
            @click="active = active === group.key ? null : group.key">
            <b aria-hidden="true">{{ group.mark }}</b>
            <span><strong>{{ group.rows.length }}</strong><span>{{ group.label }}</span><small>{{ group.hint }}</small></span>
        </button>
    </div>

    <div data-region="progress-table">
        <div v-if="!report.groups.some(group => group.rows.length)" class="panel" style="margin-top:1rem">
            <p class="muted" style="margin:0">No active agents yet. Create one under Users.</p>
        </div>
        <section v-for="group in report.groups" :key="group.key" class="pg-section" :data-pg-group="group.key"
            :hidden="!group.rows.length || (active !== null && active !== group.key)">
            <h3 class="pg-group" :class="group.tone">
                {{ group.label }} ({{ group.rows.length }}) <small>· {{ group.hint }}</small>
            </h3>
            <div class="pg-cards">
                <div v-for="row in group.rows" :key="row.id" class="pg-card" :class="group.tone">
                    <div class="pg-top">
                        <span class="pg-av" aria-hidden="true">{{ row.initials }}</span>
                        <div class="pg-who">
                            <a :href="row.url" :title="group.label + ': ' + row.reason">{{ row.name }}</a>
                            <small>{{ row.reason }}</small>
                        </div>
                        <PinButton :model="{ type: 'user', id: row.id }" />
                    </div>
                    <div class="pg-nums">
                        <div v-for="[key, label, title] in metrics" :key="key" :title="title"
                            :class="{ late: key === 'overdue_tickets' && row[key] > 0 }">
                            <strong>{{ row[key] }}</strong><span>{{ label }}</span>
                        </div>
                    </div>
                    <div v-if="row.planned" class="pg-plan" title="Tickets due in this period">
                        <div class="pg-bar" :class="{ low: row.plan_percent < 50, mid: row.plan_percent >= 50 && row.plan_percent < 100 }">
                            <span :style="{ width: row.plan_percent + '%' }"></span>
                        </div>
                        <div class="pg-cap">Due work: {{ row.plan_done }} of {{ row.planned }} done ({{ row.plan_percent }}%)</div>
                    </div>
                    <div v-else-if="row.open" class="pg-load"
                        :title="row.open + ' open, ' + row.overdue_tickets + ' of them overdue (bar compared with the busiest agent)'">
                        <span>Load</span>
                        <i :style="{ width: Math.max(8, Math.round(row.open / report.maxOpen * 100)) + '%' }">
                            <em class="bad" :style="{ width: Math.round(row.overdue_tickets / row.open * 100) + '%' }"></em>
                            <em class="ok" style="flex:1"></em>
                        </i>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
