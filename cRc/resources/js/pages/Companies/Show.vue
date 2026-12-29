<script setup>
import PartialsCompanyLogo from '../../Components/CompanyLogo.vue';
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import ComponentsModal from '../../Components/Modal.vue';
import CompaniesFields from '../../Components/Companies/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="co-top" data-region="company-head">
        <div class="co-id">
            <PartialsCompanyLogo :model="model.companyLogo" />
            <div style="min-width:0">
                <h2>{{ model.name }}
                    <span :class="'tag ' + (model.is_active ?? '')">{{ model.is_active2 }}</span></h2>
                <div class="co-meta">
                    <span class="co-chip">{{ model.company_code }}</span>
                    <span class="co-chip">{{ model.industry }}</span>
                    <span class="co-chip">{{ model.city }}</span>
                    <span class="co-chip">{{ model.email }}</span>
                    <span class="co-chip">{{ model.phone }}</span>
                </div>
            </div>
        </div>
        <span class="co-actions">
            <template v-if="model.showIsAdmin">
                <a class="btn light" id="edit-company-link" data-modal="company-edit-modal" :href="model.companiesEditUrl">Edit</a>
                <form method="POST" :action="model.companiesActiveUrl" style="display:inline">
                    <input type="hidden" name="_token" :value="model.csrf_token"> <input type="hidden" name="_method" value="PATCH">
                    <button class="btn light" type="submit">{{ model.is_active3 }}</button>
                </form>
            </template>
        </span>
    </div>
    <PartialsFlash :model="model.flash" />

    <div data-region="company-body">
        <div class="co-tiles">
            <template v-for="(item1, index1) in model.fb37aRows" :key="index1">
                <a class="co-tile" :style="'--c:' + (item1.color ?? '')" :href="item1.ticketsIndexUrl">
                    <b>{{ item1.count }}</b>
                    <span>{{ item1.s }}</span>
                </a>
            </template>
        </div>

        <div class="co-card">
            <div class="co-card-head">
                <div>
                    <h3>Contacts</h3>
                    <div class="sub">People at {{ model.name2 }} we talk to</div>
                </div>
                <template v-if="model.showIsAdmin2"><a class="btn" :href="model.contactsIndexUrl">+ Add contact</a></template>
            </div>
            <DataGrid>
                <tr><th>Name</th><th>Position</th><th>Phone</th><th>Email</th><th>Status</th></tr>
                <template v-if="model.contactsRows.length"><template v-for="(item1, index1) in model.contactsRows" :key="index1">
                    <tr>
                        <td><a :href="item1.contactsShowUrl">{{ item1.full_name }}</a> <template v-if="item1.showIsPrimary"><span class="tag">Primary</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                        <td>{{ item1.position }}</td>
                        <td>{{ item1.phone }}</td>
                        <td>{{ item1.email }}</td>
                        <td><span :class="'tag ' + (item1.is_active ?? '')">{{ item1.is_active2 }}</span></td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="5" class="muted">No contacts yet.</td></tr>
                </template>
            </DataGrid>
        </div>

        <div class="co-card">
            <div class="co-card-head">
                <div>
                    <h3>Tickets <span class="muted" style="font-weight:normal">({{ model.count }})</span></h3>
                    <div class="sub">Unresolved first, then by priority</div>
                </div>
                <a class="btn outline" :href="model.ticketsIndexUrl">Open in ticket list</a>
            </div>
            <DataGrid data-page-size="5">
                <tr><th>No</th><th data-flex="2.6">Title and details</th><th data-flex="1.4">Contact</th><th>Type</th><th>Priority</th><th data-flex="1.2">Status</th>
                    <template v-if="model.showIsAdmin3"><th data-flex="1.4">Assigned to</th></template><th data-flex="1.7">Due</th><th data-flex="1.5">Created</th></tr>
                <template v-if="model.ticketsRows.length"><template v-for="(item1, index1) in model.ticketsRows" :key="index1">
                    <tr>
                        <td class="co-nowrap"><a :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a> <PartialsPinButton :model="item1.pinButton2" /></td>
                        <td><strong class="one-line">{{ item1.title }}</strong><template v-if="item1.showDescription"><div class="muted one-line" style="font-size:.85rem">{{ item1.description }}</div></template></td>
                        <td>{{ item1.full_name2 }}</td>
                        <td><span :class="'pill ' + (item1.topic ?? '')">{{ item1.topic2 }}</span></td>
                        <td><span :class="'tag ' + (item1.priority ?? '')">{{ item1.priority2 }}</span></td>
                        <td><span :class="'pill st-' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                        <template v-if="item1.showIsAdmin"><td><span v-html="item1.assignee"></span></td></template>
                        <td><template v-if="item1.showDueAt"><span :class="'nw co-nowrap ' + (item1.isOverdue ?? '')">{{ item1.formattedDate }}</span></template><template v-else><span class="muted">-</span></template></td>
                        <td><span class="co-nowrap">{{ item1.formattedDate2 }}</span><div class="muted co-nowrap" style="font-size:.8rem">Updated {{ item1.formattedDate3 }}</div></td>
                    </tr>
                </template></template><template v-else>
                    <tr><td :colspan="model.isAdmin" class="muted">No tickets for this company yet.</td></tr>
                </template>
            </DataGrid>
        </div>
    </div>

    <template v-if="model.showIsAdmin4">
        <ComponentsModal :model="model.modal">
            <CompaniesFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>

<style>

    .co-top{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;padding:1.4rem 1.6rem;border:1px solid #e8eaf0;border-radius:14px;box-shadow:0 1px 2px #1f1a5c0f}
    .co-id{display:flex;align-items:center;gap:1rem;min-width:0}
    .co-avatar{flex:0 0 auto;width:56px;height:56px;border-radius:16px;display:grid;place-items:center;font-size:1.5rem;font-weight:700;color:#fff;background:linear-gradient(135deg,#5B4BDB,#2f80ed)}
    .co-avatar.has-logo{background:#fff;border:1px solid #e8eaf0;overflow:hidden}
    .co-avatar img{width:100%;height:100%;object-fit:contain;padding:6px}
    .co-top h2{margin:0;font-size:1.5rem;color:#1f2933;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
    .co-meta{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.5rem}
    .co-chip{font-size:.82rem;color:#52606d;background:#f1f3f9;border-radius:999px;padding:.2rem .7rem}
    .co-actions{display:flex;gap:.5rem;align-items:center}
    .co-tiles{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:.7rem}
    .co-tile{display:flex;align-items:baseline;gap:.5rem;min-width:120px;background:#fff;border:1px solid #e8eaf0;border-left:4px solid var(--c);border-radius:10px;padding:.45rem .85rem;text-decoration:none;box-shadow:0 1px 2px #1f1a5c0f;transition:transform .12s,box-shadow .12s}
    .co-tile:hover{transform:translateY(-2px);box-shadow:0 6px 16px #1f1a5c1f;text-decoration:none}
    .co-tile b{font-size:1.2rem;line-height:1.4;color:#1f2933}
    .co-tile span{font-size:.76rem;color:#7b8794;text-transform:uppercase;letter-spacing:.04em}
    .co-card{margin-top:1rem;background:#fff;border:1px solid #e8eaf0;border-radius:14px;padding:1.2rem 1.4rem 1.4rem;box-shadow:0 1px 2px #1f1a5c0f;min-width:0}
    .co-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:.4rem}
    .co-card-head h3{margin:0;font-size:1.1rem;color:#1f2933}
    .co-card-head .sub{font-size:.82rem;color:#7b8794;margin-top:.1rem}
    .co-nowrap{white-space:nowrap}
</style>
