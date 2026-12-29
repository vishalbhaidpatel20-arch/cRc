<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPager from '../../../Components/Pager.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import AdminTenantsFields from '../../../Components/Admin/Tenants/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Tenants</h2>
            <a class="btn" data-modal="tenant-modal" :href="model.adminTenantsCreateUrl">+ New tenant</a>
        </div>
        <PartialsFlash :model="model.flash" />

        <div data-region="results">
            <DataGrid>
                <tr><th>Name</th><th>Domain</th><th>Plan</th><th>Status</th><th>Created</th></tr>
                <template v-if="model.tenantsRows.length"><template v-for="(item1, index1) in model.tenantsRows" :key="index1">

                    <tr :class="item1.classes">
                        <td>{{ item1.name }} <template v-if="item1.showHighlight"><span class="pill green">New</span></template></td>
                        <td>
                            <template v-if="item1.showDomain">
                                <a :href="item1.isSecure" target="_blank" rel="noopener">{{ item1.domain }}</a>
                            </template><template v-else>
                                <span class="muted">Not configured</span>
                            </template>
                            <a :href="item1.adminTenantsDomainEditUrl">{{ item1.domain2 }}</a>
                        </td>
                        <td>{{ item1.plan }}</td>
                        <td><span :class="'pill ' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                        <td>{{ item1.formattedDate }}</td>
                    </tr>
                </template></template><template v-else>
                    <tr><td colspan="5" class="muted">No tenants found.</td></tr>
                </template>
            </DataGrid>
            <PartialsPager :model="model.pager" />
        </div>
    </div>

    <ComponentsModal :model="model.modal">
        <AdminTenantsFields :model="model.fields" />
    </ComponentsModal>
</template>
