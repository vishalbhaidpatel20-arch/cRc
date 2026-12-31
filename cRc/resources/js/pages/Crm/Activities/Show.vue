<script setup>
import StatusExpand from '../../../Components/StatusExpand.vue';
import { useStatusExpansion } from '../../../Components/statusExpansion';
const expanded = useStatusExpansion();
import '../../../../css/crm.css';
import CrmActivitiesCards from '../../../Components/Crm/Activities/Cards.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmRecordPage from '../../../Components/Crm/RecordPage.vue';
import CrmTimeline from '../../../Components/Crm/Timeline.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmActivitiesPlanFields from '../../../Components/Crm/Activities/PlanFields.vue';
import CrmActivitiesFinish from '../../../Components/Crm/Activities/Finish.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <CrmActivitiesCards v-if="!expanded" :model="model.cards" />
    <CrmRecordPage :name="model.title" :type="model.kind" :list-url="model.list" :expanded="expanded" :previous-url="model.previousActivityUrl" :next-url="model.nextActivityUrl"
        :sections="[{ id: 'information', label: model.kind + ' information' }, { id: 'linked', label: 'Linked records', count: model.aboutRows.length }]" :timeline-count="model.timelineRows.length">
        <template #heading><h2>{{ model.title }} <span :class="'pill act-' + model.state">{{ model.state2 }}</span><span v-if="model.showOutcome" class="muted">{{ model.outcome }}</span></h2></template>
        <template #actions>
            <StatusExpand :expanded="expanded" @toggle="expanded = !expanded" />
            <template v-if="model.canItem"><a class="btn" :href="(model.crmActivitiesShowUrl ?? '') + '#finish'" :data-modal="'finish-' + (model.crm_activity_id ?? '')">✓ Finish</a><a class="btn outline" :href="(model.crmActivitiesShowUrl2 ?? '') + '#edit'" :data-modal="'plan-edit-' + (model.crm_activity_id2 ?? '')">Edit</a></template>
        </template>
        <template #notice><PartialsFlash :model="model.flash" /></template>
        <template #summary>
            <div class="crm-record-summary crm-activity-summary">
                <div><small>Status</small><strong>{{ model.state3 }}</strong></div>
                <div><small>Due</small><strong :class="{ overdue: model.showState }">{{ model.showState ? model.due_at : model.due_at2 }}</strong></div>
                <div><small>Assigned to</small><strong>{{ model.full_name || '—' }}</strong></div>
                <div><small>About</small><strong><a v-if="model.showIsNotEmpty" :href="model.about">{{ model.about2 }}</a><span v-else>—</span></strong></div>
            </div>
        </template>
        <template #information>
            <h3>{{ model.kind }} information</h3>
            <dl class="crm-record-info">
                <div><dt>Type</dt><dd>{{ model.kind2 }}</dd></div><div><dt>Assigned to</dt><dd>{{ model.full_name }}</dd></div>
                <div><dt>Due</dt><dd>{{ model.due_at3 }}</dd></div><div><dt>Reminder</dt><dd>{{ model.reminder }}</dd></div>
                <div v-if="model.showKind"><dt>Duration</dt><dd>{{ model.duration_minutes }}</dd></div><div v-if="model.showKind2"><dt>Call outcome</dt><dd>{{ model.outcome2 }}</dd></div>
                <div><dt>Status</dt><dd>{{ model.state3 }}</dd></div><div><dt>Created at</dt><dd>{{ model.formattedDate }}</dd></div>
                <div class="wide"><dt>Notes</dt><dd>{{ model.body || 'No notes.' }}<a v-if="model.canItem2" :href="'#edit'" :data-modal="'plan-edit-' + (model.crm_activity_id3 ?? '')">Edit notes</a></dd></div>
            </dl>
        </template>
        <template #linked>
            <h3>Linked records</h3>
            <dl v-if="model.aboutRows.length" class="crm-record-info"><div v-for="(item, index) in model.aboutRows" :key="index"><dt>{{ item.type }}</dt><dd><a :href="item.url">{{ item.name }}</a></dd></div></dl>
            <p v-else class="muted">Not linked to any lead, account, contact or deal.</p>
            <p class="muted">Also shown on the <a :href="model.crmCalendarIndexUrl">CRM calendar</a>.</p>
        </template>
        <template #timeline><CrmTimeline :rows="model.timelineRows" empty="No timeline activity yet." /></template>
    </CrmRecordPage>

    <template v-if="model.canItem3"><ComponentsModal :model="model.modal"><CrmActivitiesPlanFields :model="model.planFields" /></ComponentsModal><CrmActivitiesFinish :model="model.finish" /></template>
</template>

<style>.crm-record-info .wide{grid-column:1/-1}.crm-record-info .wide dd a{display:block;margin-top:.5rem}.crm-activity-summary{grid-template-columns:repeat(4,minmax(0,1fr))}@media(max-width:760px){.crm-activity-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>
