<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
import PartialsUserAvatar from '../../../Components/UserAvatar.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import PartialsConversationList from '../../../Components/ConversationList.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <PartialsFlash :model="model.flash" />
    <div class="card">
        <div class="contact-grid">
            <aside data-region="agent-side">
                <div class="prof-hero">
                    <div class="prof-banner"></div>
                    <PartialsUserAvatar :model="model.userAvatar" />
                    <div class="prof-name">{{ model.full_name }}</div>
                    <div class="muted">{{ model.designation }}</div>
                    <div class="hist-tags" style="justify-content:center">
                        <span class="pill query">Agent</span>
                        <span :class="'pill ' + (model.is_active ?? '')">{{ model.is_active2 }}</span>
                    </div>
                    <div class="prof-quick">
                        <template v-if="model.showPhone"><a :href="'tel:' + (model.phone ?? '')">Call</a></template>
                        <a :href="'mailto:' + (model.email ?? '')">Email</a>
                        <template v-if="model.showWhatsappNo"><a :href="'https://wa.me/' + (model.whatsapp_no ?? '')" target="_blank" rel="noopener">WhatsApp</a></template>
                    </div>
                </div>

                <div class="prof-body">
                    <dl class="kv">
                        <dt>Company</dt><dd>{{ model.companyName }}</dd>
                        <dt>Department</dt><dd>{{ model.department }}</dd>
                        <dt>Phone</dt><dd>{{ model.phone2 }}</dd>
                        <dt>WhatsApp</dt><dd>{{ model.whatsapp_no2 }}</dd>
                        <dt>Email</dt><dd>{{ model.email2 }}</dd>
                        <dt>Companies</dt><dd>{{ model.all_companies }}</dd>
                        <dt>Joined</dt><dd>{{ model.formattedDate }}</dd>
                        <dt>Added by</dt><dd>{{ model.full_name2 }}</dd>
                        <dt>Last log</dt><dd>{{ model.formattedDate2 }}</dd>
                    </dl>

                    <template v-if="model.showAllCompanies">
                        <div class="prof-label">Works with</div>
                        <div class="hist-tags" style="margin:0 0 1rem">
                            <template v-if="model.companiesRows.length"><template v-for="(item1, index1) in model.companiesRows" :key="index1"><a class="pill teal" :href="item1.companiesShowUrl">{{ item1.name }}</a>
                            </template></template><template v-else><span class="muted" style="font-size:.9rem">No companies selected</span></template>
                        </div>
                    </template>

                    <a class="btn block" :href="model.adminProgressUrl">Team progress</a>
                    <a class="btn outline block" style="margin-top:.5rem" :href="model.ticketsIndexUrl">All their tickets</a>
                    <a class="btn outline block" style="margin-top:.5rem" :href="model.adminUsersIndexUrl">&larr; Back to users</a>
                </div>
            </aside>

            <section>
                <div class="ag-tiles" data-region="agent-stats">
                    <div class="ag-tile" style="--c:#5B4BDB"><b>{{ model.open }}</b><span>Open now</span></div>
                    <div class="ag-tile" :style="'--c:' + (model.overdue ?? '')"><b>{{ model.overdue2 }}</b><span>Overdue</span></div>
                    <div class="ag-tile" style="--c:#2fb37a"><b>{{ model.resolved_week }}</b><span>Resolved, 7 days</span></div>
                    <div class="ag-tile" style="--c:#2b9fd8"><b>{{ model.resolved_total }}</b><span>Resolved, all time</span></div>
                </div>

                <div data-region="agent-tickets">
                    <div class="ag-sec-head">
                        <h3>Tickets <span class="muted" style="font-weight:normal">({{ model.count }})</span></h3>
                        <span class="muted" style="font-size:.82rem">Unresolved first, then by priority</span>
                    </div>
                    <DataGrid data-page-size="5">
                        <tr><th>No</th><th data-flex="2.6">Title</th><th data-flex="1.6">Company</th><th>Priority</th><th data-flex="1.2">Status</th><th data-flex="1.4">Due</th></tr>
                        <template v-if="model.ticketsRows.length"><template v-for="(item1, index1) in model.ticketsRows" :key="index1">
                            <tr>
                                <td style="white-space:nowrap"><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a> <PartialsPinButton :model="item1.pinButton" /></td>
                                <td>{{ item1.title }}</td>
                                <td>{{ item1.name2 }}<div class="muted" style="font-size:.8rem">{{ item1.full_name }}</div></td>
                                <td><span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></td>
                                <td><span :class="'pill st-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                                <td><template v-if="item1.showDueAt"><span style="white-space:nowrap" :class="'nw ' + (item1.isOverdue ?? '')">{{ item1.formattedDate }}</span></template><template v-else><span class="muted">-</span></template></td>
                            </tr>
                        </template></template><template v-else>
                            <tr><td colspan="6" class="muted">No tickets assigned to {{ model.full_name3 }}.</td></tr>
                        </template>
                    </DataGrid>
                </div>

                <div data-region="agent-conversations">
                    <div class="hist-head" id="conversations">
                        <h3>Recent conversations</h3>
                        <a :href="model.interactionsIndexUrl" style="font-size:.85rem">View all</a>
                    </div>
                    <PartialsConversationList :model="model.conversationList" />
                </div>
            </section>
        </div>
    </div>
</template>

<style>

    .ag-tiles{display:flex;flex-wrap:wrap;gap:.6rem;margin-bottom:.7rem}
    .ag-tile{display:flex;align-items:baseline;gap:.5rem;min-width:120px;background:#fff;border:1px solid #e8eaf0;border-left:4px solid var(--c);border-radius:10px;padding:.45rem .85rem;box-shadow:0 1px 2px #1f1a5c0f;text-decoration:none}
    .ag-tile b{font-size:1.2rem;line-height:1.4;color:#1f2933}
    .ag-tile span{font-size:.76rem;color:#7b8794;text-transform:uppercase;letter-spacing:.04em}
    .ag-sec{margin-top:1.2rem}
    .ag-sec-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
    .ag-sec-head h3{margin:0;font-size:1.05rem;color:#1f2933}
</style>
