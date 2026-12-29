<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import DataGrid from '../../Components/DataGrid.vue';
import PartialsCompanyLogo from '../../Components/CompanyLogo.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsPager from '../../Components/Pager.vue';
import ComponentsModal from '../../Components/Modal.vue';
import CompaniesFields from '../../Components/Companies/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <div class="cl-head" style="display:flex;justify-content:space-between;align-items:center;gap:1rem">
            <div>
                <h2 style="margin:0">Companies</h2>
            </div>

            <template v-if="model.showIsAdmin"><a class="btn" id="new-company-link" data-modal="company-modal" :href="model.companiesCreateUrl">+ New company</a></template>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, code, city, industry" autocomplete="off">
            <select name="status">
                <option value="active" :selected="model.selected">Active</option>
                <option value="inactive" :selected="model.selected2">Inactive</option>
                <option value="all" :selected="model.selected3">All</option>
            </select>
            <template v-for="(item1, index1) in model.industriesRows" :key="index1">
                <select :name="item1.field" :aria-label="item1.field2">
                    <option value="">{{ item1.any }}</option>
                    <template v-for="(item2, index2) in item1.fieldRows" :key="index2"><option :value="item2.value" :selected="item2.selected">{{ item2.value2 }}</option></template>
                </select>
            </template>

        </form>

    <div data-region="results">
        <DataGrid>
            <tr><th>Code</th><th data-flex="2.4">Company name</th><th>Industry</th><th>City</th><th>Contacts</th><th>Tickets</th><th>Status</th></tr>
            <template v-if="model.companiesRows.length"><template v-for="(item1, index1) in model.companiesRows" :key="index1">
                <tr :class="item1.classes" :id="'company-' + (item1.company_id ?? '')">
                    <td><span class="cl-code">{{ item1.company_code }}</span></td>
                    <td>
                        <div class="cl-name">
                            <PartialsCompanyLogo :model="item1.companyLogo" />
                            <span style="min-width:0"><a :href="item1.companiesShowUrl">{{ item1.name }}</a><template v-if="item1.showHighlight"> <span class="pill green">New</span></template>
                                <template v-if="item1.showEmail"><small>{{ item1.email }}</small></template></span>
                            <PartialsPinButton :model="item1.pinButton" />
                        </div>
                    </td>
                    <td>{{ item1.industry }}</td>
                    <td>{{ item1.city }}</td>
                    <td>{{ item1.contacts_count }}</td>
                    <td :title="'Open ' + (item1.new_tickets_count ?? '') + ' · Working ' + (item1.working_tickets_count ?? '') + ' · Waiting ' + (item1.waiting_tickets_count ?? '') + ' · Resolved ' + (item1.open_tickets_count ?? '')">{{ item1.tickets_count }}</td>
                    <td><span :class="'pill ' + (item1.is_active ?? '')">{{ item1.is_active2 }}</span></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="7" class="muted">No companies found.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>
    </div>

    <template v-if="model.showIsAdmin2">
        <ComponentsModal :model="model.modal">
            <CompaniesFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>

<style>

    .cl-head h2{font-size:1.6rem;color:#1f2933}
    .cl-sub{margin:.15rem 0 0;font-size:.9rem;color:#7b8794}
    .cl-name{display:flex;align-items:center;gap:.7rem;min-width:0}
    .cl-ava{flex:0 0 auto;width:36px;height:36px;border-radius:10px;display:grid;place-items:center;font-weight:700;font-size:.95rem;color:#fff;background:linear-gradient(135deg,#5B4BDB,#2f80ed)}
    .cl-ava.has-logo{background:#fff;border:1px solid #e8eaf0;overflow:hidden}
    .cl-ava img{width:100%;height:100%;object-fit:contain;padding:3px}
    .cl-name a{font-weight:600}
    .cl-name small{display:block;color:#7b8794;font-size:.8rem;overflow:hidden;text-overflow:ellipsis}
    .cl-code{font-size:.8rem;color:#52606d;background:#f1f3f9;border-radius:6px;padding:.1rem .5rem}
    .filters input[name=q]{background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%237b8794' stroke-width='2' stroke-linecap='round'%3E%3Ccircle cx='7' cy='7' r='5'/%3E%3Cpath d='M11 11l4 4'/%3E%3C/svg%3E") no-repeat .7rem center;padding-left:2.2rem;border-radius:10px}
    .filters select{border-radius:10px;background:#fff}
</style>
