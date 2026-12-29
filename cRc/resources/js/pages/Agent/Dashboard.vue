<script setup>
import ComponentsStat from '../../Components/Stat.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsDashBars from '../../Components/DashBars.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="dash-hero" data-banner>
        <div>
            <div class="dash-eyebrow" data-greeting>Dashboard</div>

            <h2>{{ model.before }}'s dashboard</h2>
            <p class="dash-sub">Welcome, {{ model.full_name }}. You have <strong>{{ model.openCount }}</strong> open {{ model.openCount2 }}.</p>
        </div>
        <div class="dash-actions">
            <a class="btn" :href="model.ticketsIndexUrl">My tickets</a>
            <a class="btn outline" :href="model.ticketsIndexUrl2">+ New ticket</a>
        </div>
    </div>

    <div class="dash-stats" data-region="agent-stats">
        <ComponentsStat :model="model.stat" />
        <ComponentsStat :model="model.stat2" />
        <ComponentsStat :model="model.stat3" />
    </div>

    <div class="dash-grid">
        <div class="dash-col">
            <div class="panel" data-region="agent-next">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">Next up</h3>
                        <div class="panel-sub">Start with your highest-priority open tickets</div>
                    </div>
                    <a :href="model.ticketsIndexUrl3" style="font-size:.85rem">View all</a>
                </div>
                <DataGrid data-page-size="5">
                    <tr><th>No</th><th data-flex="3">Title</th><th>Company</th><th>Priority</th></tr>
                    <template v-if="model.topTicketsRows.length"><template v-for="(item1, index1) in model.topTicketsRows" :key="index1">
                        <tr>
                            <td><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a> <PartialsPinButton :model="item1.pinButton" /></td>
                            <td>{{ item1.title }}</td>
                            <td class="muted">{{ item1.name }}</td>
                            <td><span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></td>
                        </tr>
                    </template></template><template v-else>
                        <tr><td class="muted">Nothing open. Nice work.</td></tr>
                    </template>
                </DataGrid>
            </div>

        </div>

        <div class="dash-col">
            <div class="panel" data-region="agent-assigned">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">New assignments</h3>
                        <div class="panel-sub">Recently assigned to you</div>
                    </div>
                    <template v-if="model.showIsNotEmpty"><span class="count-chip info">{{ model.count }} new</span></template>
                </div>
                <template v-if="model.notificationsRows.length"><template v-for="(item1, index1) in model.notificationsRows" :key="index1">

                    <a class="feed-row feed-link" :href="item1.notificationsOpenUrl">
                        <div class="feed-main">
                            <div>{{ item1.text }}</div>
                            <div class="muted" style="font-size:.82rem">
                                <template v-if="item1.showVisible"><span :class="'tag ' + (item1.priority3 ?? '')">{{ item1.priority4 }}</span></template>
                                <template v-if="item1.showAssignedBy">assigned by {{ item1.assigned_by }}, </template>{{ item1.diffForHumans }}
                            </div>
                        </div>
                    </a>
                </template></template><template v-else>
                    <p class="muted" style="margin:.8rem 0 0">No new assignments.</p>
                </template>
                <template v-if="model.showIsNotEmpty2">
                    <form method="POST" :action="model.notificationsReadUrl" style="margin-top:.8rem">
                        <input type="hidden" name="_token" :value="model.csrf_token">
                        <button class="btn outline" type="submit">Mark all as read</button>
                    </form>
                </template>
            </div>

            <div class="panel" data-region="agent-priority">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">My tickets by priority</h3>
                        <div class="panel-sub">{{ model.openCount3 }} open</div>
                    </div>
                </div>
                <PartialsDashBars :model="model.dashBars" />
            </div>
        </div>
    </div>
</template>
