<script setup>
import '../../../css/calendar.css';
import PartialsFlash from '../../Components/Flash.vue';
import ComponentsStat from '../../Components/Stat.vue';
import ComponentsModal from '../../Components/Modal.vue';
import CalendarFields from '../../Components/Calendar/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <PartialsFlash :model="model.flash" />

    <div class="dash-hero" :data-server-tz="model.tz">
        <div>
            <div class="dash-eyebrow">Plan your work</div>
            <h2>Calendar</h2>
        </div>
        <div class="dash-actions">
            <a class="btn" id="new-event-link" data-modal="event-modal" :href="model.calendarIndexUrl">+ Plan something</a>
        </div>
    </div>

    <div class="dash-stats" data-region="cal-stats">
        <ComponentsStat :model="model.stat" />
        <ComponentsStat :model="model.stat2" />
        <ComponentsStat :model="model.stat3" />
    </div>

    <div class="dash-grid">
        <div class="panel" data-region="cal-main">
            <div class="cal-nav">
                <h3>{{ model.formattedDate }}</h3>
                <div class="cal-nav-btns">
                    <a class="btn outline" :href="model.calendarIndexUrl2" aria-label="Previous month">&lsaquo;</a>
                    <a class="btn outline" :href="model.calendarIndexUrl3">Today</a>
                    <a class="btn outline" :href="model.calendarIndexUrl4" aria-label="Next month">&rsaquo;</a>
                </div>
            </div>
            <div class="cal-legend">
                <span><i style="background:#f4b3b3"></i>Overdue ticket</span>
                <span><i style="background:#f7d58f"></i>Ticket due</span>
                <span><i style="background:#b9d3ff"></i>Support plan</span>
                <span><i style="background:#ffc2da"></i>CRM plan</span>
            </div>

            <div class="cal-grid">
                <template v-for="(item1, index1) in model.sunRows" :key="index1"><div class="cal-dow">{{ item1.dow }}</div></template>

                <template v-for="(item1, index1) in model.days" :key="index1">

                    <template v-for="(item2, index2) in item1.nowRows" :key="index2"></template>
                    <template v-for="(item2, index2) in item1.keyRows" :key="index2"></template>
                    <template v-for="(item2, index2) in item1.nowRows2" :key="index2"></template>
                    <a :class="'cal-day ' + (item1.month ?? '') + ' ' + (item1.today ?? '') + ' ' + (item1.key ?? '')"
                       :href="item1.calendarIndexUrl" :title="item1.formattedDate">
                        <span class="cal-num">{{ item1.day }}</span>
                        <template v-for="(item2, index2) in item1.takeRows" :key="index2"><span :class="'cal-chip ' + (item2.cls ?? '')">{{ item2.text }}</span></template>
                        <template v-if="item1.showCount"><span class="cal-more">+{{ item1.count }} more</span></template>
                    </a>
                </template>
            </div>
        </div>

        <div class="dash-side">
            <div class="panel" data-region="cal-agenda">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">{{ model.formattedDate2 }}, {{ model.formattedDate3 }}</h3>
                        <div class="panel-sub">Your day at a glance</div>
                    </div>
                    <a class="btn outline" style="padding:.3rem .7rem;font-size:.82rem" data-modal="event-modal" :href="model.calendarIndexUrl5">+ Plan</a>
                </div>

                <template v-for="(item1, index1) in model.dayEventsRows" :key="index1">

                    <div class="ag-item">
                        <div class="ag-time">{{ item1.formattedDate2 }}</div>
                        <div>
                            <div :class="'ag-title ' + (item1.isDone ?? '')"><span :class="'kind plan mod-' + (item1.module ?? '')">{{ item1.isCrm }}</span>{{ item1.title }}</div>
                            <template v-if="item1.showNotes"><div class="ag-meta" style="white-space:pre-wrap">{{ item1.notes }}</div></template>
                            <div class="ag-meta">{{ item1.remind_minutes }}<template v-if="item1.showRemindMinutes"> &middot; reminder sent </template></div>
                        </div>
                        <div class="ag-acts">
                            <form method="POST" :action="item1.calendarEventsDoneUrl"><input type="hidden" name="_token" :value="item1.csrf_token"> <input type="hidden" name="_method" value="PATCH"><button class="btn outline" type="submit">{{ item1.isDone2 }}</button></form>
                            <a class="btn outline" :data-modal="'event-edit-' + (item1.event_id ?? '')" :href="item1.calendarIndexUrl2">Edit</a>
                            <form method="POST" :action="item1.calendarEventsDestroyUrl"><input type="hidden" name="_token" :value="item1.csrf_token2"> <input type="hidden" name="_method" value="DELETE"><button class="btn outline" type="submit">Delete</button></form>
                        </div>
                    </div>
                </template>

                <template v-for="(item1, index1) in model.dayDueRows" :key="index1">

                    <div class="ag-item">
                        <div class="ag-time">{{ item1.formattedDate3 }}</div>
                        <div>
                            <div class="ag-title"><span :class="'kind ' + (item1.late ?? '')">{{ item1.late2 }}</span><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a> {{ item1.title2 }}</div>
                            <div class="ag-meta">{{ item1.name }} &middot; <span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></div>
                        </div>
                    </div>
                </template>

                <template v-if="model.showIsEmpty">
                    <p class="muted" style="margin:.9rem 0 0">Nothing on this day. Use <strong>+ Plan</strong> to schedule something.</p>
                </template>

                <template v-for="(item1, index1) in model.dayEventsRows2" :key="index1">
                    <ComponentsModal :model="item1.modal">
                        <CalendarFields :model="item1.fields" />
                    </ComponentsModal>
                </template>
            </div>

            <div class="panel" data-region="cal-overdue">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">Overdue now</h3>
                        <div class="panel-sub">Tickets past their due date</div>
                    </div>
                    <template v-if="model.showOverdueTotal"><span class="count-chip warn">{{ model.overdueTotal }}</span></template>
                </div>
                <template v-if="model.overdueRows.length"><template v-for="(item1, index1) in model.overdueRows" :key="index1">
                    <a class="od-row" :href="item1.ticketsShowUrl2">
                        <span style="min-width:0">
                            <strong>{{ item1.ticket_no2 }}</strong> {{ item1.title3 }}
                            <span class="muted" style="display:block;font-size:.8rem">{{ item1.name2 }}</span>
                        </span>
                        <span class="overdue" style="white-space:nowrap;font-size:.8rem">{{ item1.true }} late</span>
                    </a>
                </template></template><template v-else>
                    <p class="muted" style="margin:.9rem 0 0">No overdue tickets. Nice work.</p>
                </template>
                <template v-if="model.showOverdueTotal2">
                    <p style="margin:.8rem 0 0"><a :href="model.ticketsIndexUrl">See all {{ model.overdueTotal2 }} overdue tickets</a></p>
                </template>
            </div>
        </div>
    </div>

    <ComponentsModal :model="model.modal">
        <CalendarFields :model="model.fields" />
    </ComponentsModal>
</template>
