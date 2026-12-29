<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import ComponentsStat from '../../Components/Stat.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsDashBars from '../../Components/DashBars.vue';
import PartialsConversationList from '../../Components/ConversationList.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <PartialsFlash :model="model.flash" />

    <div class="dash-hero" data-banner>
        <div>
            <div class="dash-eyebrow" data-greeting>Dashboard</div>

            <h2>{{ model.before }}'s dashboard</h2>
            <p class="dash-sub">Welcome, {{ model.full_name }}. <template v-if="model.queueTotal2"><strong>{{ model.queueTotal2 }} {{ model.queueTotal3 }}</strong> {{ model.queueTotal2 === 1 ? 'needs' : 'need' }} an owner.</template><template v-else>The assignment queue is clear.</template></p>
        </div>
        <div class="dash-actions">
            <a class="btn" :href="model.ticketsIndexUrl">All tickets</a>
            <a class="btn outline" :href="model.adminProgressUrl">Team progress</a>
            <a class="btn outline" :href="model.adminUsersIndexUrl">Users</a>
            <a class="btn outline" :href="model.templatesIndexUrl">Templates</a>
            <a class="btn outline" :href="model.adminModulesIndexUrl">Modules</a>
        </div>
    </div>

    <div class="dash-stats" data-region="cards">
        <ComponentsStat :model="model.stat" />
        <ComponentsStat :model="model.stat2" />
        <ComponentsStat :model="model.stat3" />
        <ComponentsStat :model="model.stat4" />
        <ComponentsStat :model="model.stat5" />
    </div>

    <div class="sup-row">
        <div class="panel" data-region="status-tiles">

            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Tickets by status</h3>
                    <div class="panel-sub">{{ model.sum }} tickets in total</div>
                </div>
                <a :href="model.ticketsIndexUrl2" style="font-size:.85rem">View all</a>
            </div>
            <div class="st-wrap">
                <a class="st-donut" :style="'--ring:' + (model.stRing ?? '')" :href="model.ticketsIndexUrl3" title="All tickets" aria-label="All tickets">
                    <div><strong>{{ model.sum2 }}</strong><span>tickets</span></div>
                </a>
                <div class="st-tiles">
                    <template v-for="(item1, index1) in model.stInfoRows" :key="index1">

                        <a class="st-tile" :style="'--c:' + (item1.c ?? '') + ';--bg:' + (item1.bg ?? '')" :href="item1.ticketsIndexUrl">
                            <span class="st-ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon"></svg></span>
                            <span class="st-tx">
                                <b>{{ item1.n }} <small>{{ item1.stTotal }}%</small></b>
                                <span>{{ item1.st }}</span>
                                <i><em :style="'width:' + (item1.stTotal2 ?? '') + '%'"></em></i>
                            </span>
                        </a>
                    </template>
                </div>
            </div>
        </div>

        <div class="panel" data-region="team">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Team today</h3>
                    <div class="panel-sub">Daily activity and overdue work</div>
                </div>
                <a :href="model.adminProgressUrl2" style="font-size:.85rem">Team progress</a>
            </div>
            <div class="team-chips">
                <template v-for="(item1, index1) in model.eef0f3Rows" :key="index1">
                    <a class="team-chip" :style="'--c:' + (item1.c2 ?? '') + ';--bg:' + (item1.bg2 ?? '')" :href="item1.adminProgressUrl"><b>{{ item1.v }}</b>{{ item1.label }}</a>
                </template>
            </div>
            <template v-if="model.showIsNotEmpty">
                <ul class="team-late">
                    <template v-for="(item1, index1) in model.teamAttentionRows" :key="index1">
                        <li><span class="av">{{ item1.implode }}</span><a :href="item1.adminUsersShowUrl">{{ item1.full_name }}</a><span>{{ item1.reason }}</span></li>
                    </template>
                </ul>
            </template><template v-else>
                <p class="team-ok">Nobody needs attention right now.</p>
            </template>
        </div>
    </div>

    <div class="dash-grid">
        <div class="panel" data-region="queue">
            <template v-if="model.errorAssignedTo"><div class="error" style="margin-bottom:.6rem">{{ model.message }}</div></template>
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Unassigned queue</h3>
                    <div class="panel-sub">Most urgent first, then oldest</div>
                </div>
                <span :class="'count-chip ' + (model.queueTotal ?? '')">{{ model.queueTotal2 }} {{ model.queueTotal3 }} waiting</span>
            </div>
            <DataGrid data-page-size="5">
                <tr><th>Ticket</th><th data-flex="2.6">Title</th><th>Priority</th><th>Due</th><th data-nosort data-flex="3.2">Assign</th></tr>
                <template v-if="model.queueRows.length"><template v-for="(item1, index1) in model.queueRows" :key="index1">
                    <tr>
                        <td style="white-space:nowrap"><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a> <PartialsPinButton :model="item1.pinButton" /></td>
                        <td><span class="one-line">{{ item1.title }}</span><div class="muted one-line" style="font-size:.85rem">{{ item1.name }} &middot; {{ item1.full_name2 }}</div></td>
                        <td><span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></td>
                        <td :class="item1.isOverdue" style="white-space:nowrap">{{ item1.formattedDate }}</td>
                        <td style="text-align:right">
                            <form method="POST" :action="item1.ticketsAssignUrl" style="display:flex;gap:.4rem;justify-content:flex-end">
                                <input type="hidden" name="_token" :value="item1.csrf_token">
                                <input type="hidden" name="from" value="dashboard">
                                <select name="assigned_to" required :aria-label="'Assign ' + (item1.ticket_no2 ?? '') + ' to'" style="padding:.35rem;border:1px solid #cbd2d9;border-radius:6px;min-width:0;flex:1 1 150px;max-width:220px">
                                    <option value="">Assign to...</option>
                                    <template v-for="(item2, index2) in item1.assignableRows" :key="index2">
                                        <option :value="item2.user_id">{{ item2.full_name }} ({{ item2.open_total }} open)</option>
                                    </template>
                                </select>
                                <button class="btn outline" type="submit">Assign</button>
                            </form>
                        </td>
                    </tr>
                </template></template><template v-else>
                    <tr><td class="muted">The queue is empty. Every open ticket has an owner.</td></tr>
                </template>
            </DataGrid>
            <template v-if="model.showQueueTotal">
                <p style="margin:.8rem 0 0"><a :href="model.ticketsIndexUrl4">See all {{ model.queueTotal4 }} unassigned tickets</a></p>
            </template>
        </div>

        <div class="dash-side">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">Open tickets by priority</h3>
                        <div class="panel-sub">{{ model.open }} open in total</div>
                    </div>
                </div>
                <PartialsDashBars :model="model.dashBars" />
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h3 class="panel-title">Open tickets by status</h3>
                        <div class="panel-sub">Open tickets grouped by their current status</div>
                    </div>
                </div>
                <PartialsDashBars :model="model.dashBars2" />
            </div>
        </div>
    </div>

    <div class="dash-col" style="margin-top:1rem">
        <div class="panel" data-region="workload">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Workload per agent</h3>
                    <div class="panel-sub">Open tickets by priority, busiest first</div>
                </div>
                <span class="legend">
                    <template v-for="(item1, index1) in model.colorsRows" :key="index1"><span class="legend-dot" :style="'background:' + (item1.c3 ?? '')"></span> {{ item1.p }}</template>
                </span>
            </div>
            <DataGrid data-page-size="8">
                <tr><th>Agent</th><th data-flex="3" data-nosort>Open tickets by priority</th><th>Total</th><th>Overdue</th><th></th></tr>
                <template v-if="model.workloadRows.length"><template v-for="(item1, index1) in model.workloadRows" :key="index1">
                    <tr>
                        <td>{{ item1.full_name3 }} <template v-if="item1.showIsActive"><span class="pill late">Deactivated</span></template> <PartialsPinButton :model="item1.pinButton2" /></td>
                        <td>
                            <template v-if="item1.showOpenTotal">
                                <div class="bar" :style="'width:' + (item1.maxOpen ?? '') + '%'" :title="(item1.critical ?? '') + ' critical, ' + (item1.high ?? '') + ' high, ' + (item1.medium ?? '') + ' medium, ' + (item1.low ?? '') + ' low'">
                                    <template v-for="(item2, index2) in item1.colorsRows" :key="index2"><template v-if="item2.showP"><span :style="'flex:' + (item2.p ?? '') + ';background:' + (item2.c ?? '')"></span></template> </template>
                                </div>
                            </template><template v-else>
                                <span class="muted">No open tickets</span>
                            </template>
                        </td>
                        <td><strong>{{ item1.open_total }}</strong></td>
                        <td :class="item1.overdue">{{ item1.overdue2 }}</td>
                        <td style="text-align:right"><a :href="item1.ticketsIndexUrl2">View tickets</a></td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="5" class="muted">No agents yet. Create one under Users.</td></tr>
                </template>
            </DataGrid>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h3 class="panel-title">Recent conversations</h3>
                    <div class="panel-sub">The latest five across the team</div>
                </div>
                <a :href="model.interactionsIndexUrl" style="font-size:.85rem">View all</a>
            </div>
            <div class="hist-grid">
                <PartialsConversationList :model="model.conversationList" />
            </div>
        </div>
    </div>
</template>

<style>

    /* Support dashboard: every ticket status (donut + tiles) and the team's day (Team progress in short). */
    .sup-row{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:.75rem;margin-top:.75rem}
    .st-wrap{display:flex;align-items:center;gap:1rem;margin-top:.6rem}
    .st-donut{position:relative;flex:0 0 100px;height:100px;border-radius:50%;background:var(--ring);display:grid;place-items:center;transition:transform .2s}
    .st-donut:hover{transform:scale(1.03)}
    .st-donut::after{content:"";position:absolute;inset:12px;border-radius:50%;background:#fff;box-shadow:inset 0 2px 6px #1f1a5c14}
    .st-donut div{position:relative;z-index:1;text-align:center;line-height:1.1}
    .st-donut strong{display:block;font-size:1.3rem;color:#1F1A5C}
    .st-donut span{font-size:.72rem;color:#7b8794;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
    .st-tiles{flex:1;min-width:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem}
    .st-tile{position:relative;display:flex;align-items:center;gap:.7rem;padding:.45rem .65rem;border-radius:12px;background:#fff;border:1px solid #eceef5;color:inherit;text-decoration:none;transition:border-color .15s,transform .15s,box-shadow .15s}
    .st-tile:hover{border-color:var(--c);transform:translateY(-2px);box-shadow:0 10px 20px -12px var(--c)}
    .st-ic{flex:0 0 32px;height:32px;border-radius:9px;display:grid;place-items:center;background:var(--bg);color:var(--c)}
    .st-tx{flex:1;min-width:0}
    .st-tx b{display:flex;justify-content:space-between;align-items:baseline;font-size:1.1rem;color:#1f2933;line-height:1.1}
    .st-tx b small{font-size:.74rem;font-weight:600;color:var(--c)}
    .st-tx span{display:block;font-size:.8rem;font-weight:600;color:#52606d}
    .st-tx i{display:block;height:4px;margin-top:.35rem;border-radius:2px;background:#eef0f3;overflow:hidden}
    .st-tx i em{display:block;height:100%;border-radius:2px;background:var(--c)}
    .team-chips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem;margin-top:.6rem}
    .team-chip{display:flex;align-items:center;gap:.55rem;padding:.4rem .6rem;border-radius:10px;background:var(--bg);color:var(--c);font-size:.82rem;font-weight:600;text-decoration:none;transition:transform .15s}
    .team-chip:hover{transform:translateY(-1px)}
    .team-chip b{font-size:1.1rem;min-width:1.3rem;line-height:1}
    .team-late{margin:.8rem 0 0;padding:0;list-style:none;font-size:.84rem}
    .team-late li{display:flex;align-items:center;gap:.55rem;padding:.4rem 0;border-top:1px solid #f0f2f6}
    .team-late .av{flex:0 0 28px;height:28px;border-radius:50%;display:grid;place-items:center;background:#fde8e8;color:#c92a2a;font-size:.72rem;font-weight:700}
    .team-late a{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
    .team-late span{color:#c92a2a;white-space:nowrap;font-size:.78rem}
    .team-ok{margin:.8rem 0 0;padding:.55rem .7rem;border-radius:10px;background:#f2fbf6;color:#0b7a4b;font-size:.84rem;font-weight:600}
    @media (max-width:1100px){.sup-row{grid-template-columns:1fr}}
    @media (max-width:640px){.st-wrap{flex-direction:column;align-items:stretch}.st-donut{align-self:center}}
    @media (max-width:420px){.st-tiles{grid-template-columns:1fr}}
</style>
