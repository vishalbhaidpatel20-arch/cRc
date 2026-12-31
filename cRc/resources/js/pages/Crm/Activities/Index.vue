<script setup>
import StatusExpand from '../../../Components/StatusExpand.vue';
import { ref } from 'vue';
const filtersOpen = ref(false);
import { useStatusExpansion } from '../../../Components/statusExpansion';
const expanded = useStatusExpansion();
import '../../../../css/crm.css';
import CrmActivitiesCards from '../../../Components/Crm/Activities/Cards.vue';
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import CrmActivitiesPlanFields from '../../../Components/Crm/Activities/PlanFields.vue';
import CrmActivitiesFinish from '../../../Components/Crm/Activities/Finish.vue';
import PartialsPager from '../../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div hidden data-no-footer></div>
    <CrmActivitiesCards v-if="!expanded" :model="model.cards" />
    <div class="card" :class="{ 'status-section-expanded': expanded }">
        <div class="crm-head">
            <h2>{{ model.slug }}</h2>
            <div class="crm-actions">
                <StatusExpand :expanded="expanded" filters :filters-open="filtersOpen"
                    @toggle="expanded = !expanded" @toggle-filters="filtersOpen = !filtersOpen" />
                <a class="btn outline" :href="model.crmCalendarIndexUrl">Calendar</a>
                <a class="btn" :id="'new-' + (model.kind ?? '') + '-link'" data-modal="plan-modal" :href="model.crmUrl">+ Plan {{ model.kind2 }}</a>
            </div>
        </div>
        <PartialsFlash :model="model.flash" />

        <form v-show="!expanded || filtersOpen" method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search title and notes" autocomplete="off">
            <template v-if="model.showStatus"><input type="hidden" name="status" :value="model.status"></template>
            <select name="due" aria-label="Due">
                <option value="">Any time</option>
                <option value="overdue" :selected="model.selected">Overdue</option>
                <option value="today" :selected="model.selected2">Due today</option>
                <option value="week" :selected="model.selected3">Next 7 days</option>
            </select>
            <template v-if="model.showIsNotEmpty">
                <select name="owner_id" aria-label="For">
                    <option value="">Anyone</option>
                    <template v-for="(item1, index1) in model.ownersRows" :key="index1"><option :value="item1.user_id" :selected="item1.selected">{{ item1.full_name }}</option></template>
                </select>
            </template>

        </form>

        <div data-region="results">
            <DataGrid :expanded="expanded" fill-page size-target="#status-page-size">
                <tr><th>Due</th><th data-flex="3">Title</th><th>About</th><th>Status</th><template v-if="model.showKind"><th>Minutes</th></template><th>For</th><th data-nosort></th></tr>
                <template v-if="model.itemsRows.length"><template v-for="(item1, index1) in model.itemsRows" :key="index1">
                    <tr :id="'activity-' + (item1.crm_activity_id ?? '')">
                        <td class="nw">{{ item1.formattedDate }}</td>
                        <td><a :href="item1.crmActivitiesShowUrl">{{ item1.title }}</a><template v-if="item1.showBody"><div class="muted" style="white-space:pre-wrap">{{ item1.body }}</div></template></td>
                        <td>
                            <template v-if="item1.showDeal"><a :href="item1.crmDealsShowUrl">{{ item1.name }}</a>
                            </template><template v-else-if="item1.showContact"><a :href="item1.crmContactsShowUrl">{{ item1.name2 }}</a>
                            </template><template v-else-if="item1.showAccount"><a :href="item1.crmAccountsShowUrl">{{ item1.name3 }}</a>
                            </template><template v-else-if="item1.showLead"><a :href="item1.crmLeadsShowUrl">{{ item1.name4 }}</a></template>
                        </td>
                        <td><span :class="'pill act-' + (item1.isOverdue ?? '')">{{ item1.isOverdue2 }}</span><template v-if="item1.showOutcome"> <span class="muted">{{ item1.outcome }}</span></template></td>
                        <template v-if="item1.showKind"><td>{{ item1.duration_minutes }}</td></template>
                        <td>{{ item1.full_name2 }}</td>
                        <td style="white-space:nowrap">
                            <template v-if="item1.canA">
                                <a :href="'#activity-' + (item1.crm_activity_id2 ?? '')" :data-modal="'plan-edit-' + (item1.crm_activity_id3 ?? '')">Edit</a>
                                <a class="btn light" :href="'#activity-' + (item1.crm_activity_id4 ?? '')" :data-modal="'finish-' + (item1.crm_activity_id5 ?? '')">Finish</a>
                            </template>
                        </td>
                    </tr>
                </template></template><template v-else>
                    <tr><td :colspan="model.kind3" class="muted">Nothing here.</td></tr>
                </template>
            </DataGrid>

            <template v-for="(item1, index1) in model.itemsRows2" :key="index1">
                <template v-if="item1.canA2">
                    <ComponentsModal :model="item1.modal">
                        <CrmActivitiesPlanFields :model="item1.planFields" />
                    </ComponentsModal>
                    <CrmActivitiesFinish :model="item1.finish" />
                </template>
            </template>
            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <ComponentsModal :model="model.modal">
        <CrmActivitiesPlanFields :model="model.planFields" />
    </ComponentsModal>
</template>
