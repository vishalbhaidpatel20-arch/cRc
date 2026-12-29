<script setup>
import '../../../../css/calendar.css';
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmActivitiesFinish from '../../../Components/Crm/Activities/Finish.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmActivitiesPlanFields from '../../../Components/Crm/Activities/PlanFields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>


    <PartialsFlash :model="model.flash" />

    <div class="dash-hero">
        <div>
            <div class="dash-eyebrow">CRM Desk</div>
            <h2>CRM calendar</h2>
        </div>
        <div class="dash-actions">
            <a class="btn outline" :href="model.crmTasksIndexUrl">Tasks</a>
            <a class="btn outline" :href="model.crmMeetingsIndexUrl">Meetings</a>
            <a class="btn outline" :href="model.crmCallsIndexUrl">Calls</a>
            <a class="btn" id="new-plan-link" data-modal="crm-plan-modal" :href="model.crmCalendarIndexUrl">+ Plan something</a>
        </div>
    </div>

    <div class="dash-grid">
        <div class="panel" data-region="cal-main">
            <div class="cal-nav">
                <h3>{{ model.formattedDate }}</h3>
                <div class="cal-nav-btns">
                    <a class="btn outline" :href="model.crmCalendarIndexUrl2" aria-label="Previous month">&lsaquo;</a>
                    <a class="btn outline" :href="model.crmCalendarIndexUrl3">Today</a>
                    <a class="btn outline" :href="model.crmCalendarIndexUrl4" aria-label="Next month">&rsaquo;</a>
                </div>
            </div>
            <template v-if="model.showIsNotEmpty">
                <form method="GET" class="filters" style="margin-bottom:.6rem">
                    <input type="hidden" name="month" :value="model.ym">
                    <select name="user_id" aria-label="Whose calendar">
                        <template v-for="(item1, index1) in model.formOwnersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected">{{ item1.full_name }}</option></template>
                    </select>

                </form>
            </template>
            <div class="cal-legend"><span><i style="background:#e8e4ff"></i>Planned</span><span><i style="background:#fde8e8"></i>Overdue</span><span><i style="background:#eef0f3"></i>Done</span><span><i style="background:#ffc2da"></i>Your CRM plan</span></div>
            <div class="cal-grid">
                <template v-for="(item1, index1) in model.sunRows" :key="index1"><div class="cal-dow">{{ item1.dow }}</div></template>
                <template v-for="(item1, index1) in model.days" :key="index1">

                    <a :href="item1.crmCalendarIndexUrl" :class="item1.classes">
                        <span class="cal-num">{{ item1.day }}</span>
                        <template v-for="(item2, index2) in item1.takeRows" :key="index2">
                            <span :class="'cal-chip ' + (item2.status ?? '')">{{ item2.kind }}: {{ item2.title }}</span>
                        </template>
                        <template v-for="(item2, index2) in item1.countRows" :key="index2">
                            <span class="cal-chip plan mod-crm">{{ item2.formattedDate }}{{ item2.title2 }}</span>
                        </template>
                        <template v-if="item1.showCount"><span class="cal-more">+{{ item1.count }} more</span></template>
                    </a>
                </template>
            </div>
        </div>

        <div class="panel" data-region="cal-day">
            <h3 style="margin-top:0">{{ model.formattedDate2 }}</h3>
            <template v-if="model.dayItemsRows.length"><template v-for="(item1, index1) in model.dayItemsRows" :key="index1">
                <div class="ag-item">
                    <div class="ag-time">{{ item1.formattedDate }}</div>
                    <div>
                        <div :class="'ag-title ' + (item1.status ?? '')"><span :class="'kind ' + (item1.isOverdue ?? '')">{{ item1.kind }}</span><a :href="item1.crmActivitiesShowUrl">{{ item1.title }}</a></div>
                        <div class="ag-meta">{{ item1.relatedName }}<template v-if="item1.showDurationMinutes"> · {{ item1.duration_minutes }} min </template></div>
                    </div>
                    <div class="ag-acts">
                        <template v-if="item1.canA">
                            <a class="btn light" href="#" :data-modal="'finish-' + (item1.crm_activity_id ?? '')">Finish</a>
                        </template>
                    </div>
                </div>
                <template v-if="item1.canA2">
                    <CrmActivitiesFinish :model="item1.finish" />
                </template>
            </template></template><template v-else>
                <template v-if="model.showSk"><p class="muted">Nothing planned for this day.</p></template>
            </template>
            <template v-for="(item1, index1) in model.skRows" :key="index1">
                <div class="ag-item">
                    <div class="ag-time">{{ item1.formattedDate2 }}</div>
                    <div>
                        <div :class="'ag-title ' + (item1.isDone ?? '')"><span class="kind plan mod-crm">CRM plan</span>{{ item1.title2 }}</div>
                        <template v-if="item1.showNotes"><div class="ag-meta" style="white-space:pre-wrap">{{ item1.notes }}</div></template>
                    </div>
                    <div class="ag-acts"><a class="btn light" :href="item1.calendarIndexUrl">Open in calendar</a></div>
                </div>
            </template>
        </div>
    </div>

    <ComponentsModal :model="model.modal">
        <CrmActivitiesPlanFields :model="model.planFields" />
    </ComponentsModal>
</template>
