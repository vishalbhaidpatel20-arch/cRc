<script setup>
import '../../../../css/crm.css';
import CrmActivitiesCards from '../../../Components/Crm/Activities/Cards.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmAvatar from '../../../Components/Crm/Avatar.vue';
import CrmTabs from '../../../Components/Crm/Tabs.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmActivitiesPlanFields from '../../../Components/Crm/Activities/PlanFields.vue';
import CrmActivitiesFinish from '../../../Components/Crm/Activities/Finish.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <CrmActivitiesCards :model="model.cards" />
    <PartialsFlash :model="model.flash" />

    <article class="crm-sheet">
        <div class="crm-sheet-top">
            <div class="crm-trail"><a :href="model.list">{{ model.label }}</a><i>›</i>Details</div>
            <div class="crm-actions">
                <template v-if="model.canItem">
                    <a class="btn" :href="(model.crmActivitiesShowUrl ?? '') + '#finish'" :data-modal="'finish-' + (model.crm_activity_id ?? '')">✓ Finish</a>
                    <a class="btn outline" :href="(model.crmActivitiesShowUrl2 ?? '') + '#edit'" :data-modal="'plan-edit-' + (model.crm_activity_id2 ?? '')">Edit</a>
                </template>
            </div>
        </div>

        <div class="crm-hero">
            <CrmAvatar :model="model.avatar" />
            <div style="min-width:0">
                <h2>{{ model.title }}</h2>
                <div class="crm-sub">
                    <span class="pill">{{ model.kind }}</span>
                    <span :class="'pill act-' + (model.state ?? '')">{{ model.state2 }}</span>
                    <template v-if="model.showOutcome"><span class="muted">{{ model.outcome }}</span></template>
                </div>
            </div>
        </div>

        <div class="crm-keys">
            <div class="crm-key"><span>Status</span><span>{{ model.state3 }}</span></div>
            <div class="crm-key"><span>Due</span><span><template v-if="model.showState"><span class="overdue">{{ model.due_at }}</span></template><template v-else>{{ model.due_at2 }}</template></span></div>
            <div class="crm-key"><span>About</span><span><template v-if="model.showIsNotEmpty"><a :href="model.about">{{ model.about2 }}</a></template><template v-else> — </template></span></div>
        </div>

        <div class="crm-tabs">
            <CrmTabs :model="model.tabs" />

            <section class="crm-panel" aria-label="Overview">
                <dl class="crm-kv">
                    <div><dt>Type</dt><dd>{{ model.kind2 }}</dd></div>
                    <div><dt>Assigned to</dt><dd>{{ model.full_name }}</dd></div>
                    <div><dt>Due</dt><dd>{{ model.due_at3 }}</dd></div>
                    <div><dt>Reminder</dt><dd>{{ model.reminder }}</dd></div>
                    <template v-if="model.showKind"><div><dt>Duration</dt><dd>{{ model.duration_minutes }}</dd></div></template>
                    <template v-if="model.showKind2"><div><dt>Call outcome</dt><dd>{{ model.outcome2 }}</dd></div></template>
                    <div class="wide"><dt>Notes</dt><dd>
                        <template v-if="model.showBody"><div class="crm-note">{{ model.body }}</div></template><template v-else><span class="muted">No notes.</span></template>
                        <template v-if="model.canItem2"><div class="crm-note-meta"><a href="#edit" :data-modal="'plan-edit-' + (model.crm_activity_id3 ?? '')">Edit notes</a></div></template>
                    </dd></div>
                </dl>

                <h3 class="crm-section">Record info</h3>
                <dl class="crm-kv">
                    <div><dt>Created at</dt><dd>{{ model.formattedDate }}</dd></div>
                    <div><dt>{{ model.status }}</dt><dd>{{ model.isOpen }}</dd></div>
                    <div><dt>Reminder sent</dt><dd>{{ model.reminded_at }}</dd></div>
                    <div><dt>Can change</dt><dd>{{ model.isOpen2 }}</dd></div>
                </dl>
            </section>

            <section class="crm-panel" aria-label="Linked records and history">
                <dl class="crm-kv">
                    <template v-if="model.aboutRows.length"><template v-for="(item1, index1) in model.aboutRows" :key="index1">
                        <div><dt>{{ item1.type }}</dt><dd><a :href="item1.url">{{ item1.name }}</a></dd></div>
                    </template></template><template v-else>
                        <div class="wide"><dd class="muted">Not linked to any lead, account, contact or deal.</dd></div>
                    </template>
                </dl>
                <p class="muted" style="margin-bottom:0">It is also on the <a :href="model.crmCalendarIndexUrl">CRM calendar</a> for that day.</p>
            </section>
        </div>
    </article>

    <template v-if="model.canItem3">
        <ComponentsModal :model="model.modal">
            <CrmActivitiesPlanFields :model="model.planFields" />
        </ComponentsModal>
        <CrmActivitiesFinish :model="model.finish" />
    </template>
</template>
