<script setup>
import PartialsFlash from '../../../Components/Flash.vue';
import DataGrid from '../../../Components/DataGrid.vue';
import PartialsPinButton from '../../../Components/PinButton.vue';
import PartialsPager from '../../../Components/Pager.vue';
import ComponentsModal from '../../../Components/Modal.vue';
import AdminUsersFields from '../../../Components/Admin/Users/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Users</h2>
            <a class="btn outline" style="margin-left:auto;margin-right:.5rem" :href="model.adminProfileRequestsIndexUrl">Profile requests <template v-if="model.showPendingRequests"><span class="pill late">{{ model.pendingRequests }}</span></template></a>
            <a class="btn" id="new-user-link" data-modal="user-modal" :href="model.adminUsersCreateUrl">+ New agent</a>
        </div>
        <PartialsFlash :model="model.flash" />

        <form method="GET" class="filters">
            <input name="q" :value="model.q" placeholder="Search" title="Search name, email, phone or role" autocomplete="off">

        </form>

    <div data-region="results">

        <template v-for="(item1, index1) in model.usersRows" :key="index1">
            <template v-if="item1.showIsAgent">
                <form :id="'delete-user-' + (item1.user_id ?? '')" method="POST" :action="item1.adminUsersDestroyUrl"
                      :data-confirm="'Delete agent ' + (item1.full_name ?? '') + '? They can no longer sign in and their open tickets go back to the unassigned queue. You can restore them later from Deleted agents.'">
                    <input type="hidden" name="_token" :value="item1.csrf_token">
                    <input type="hidden" name="_method" value="DELETE">
                </form>
            </template>
        </template>
        <DataGrid>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Company</th><th>Clients</th><th>Status</th><th data-nosort>Actions</th></tr>
            <template v-if="model.usersRows2.length"><template v-for="(item1, index1) in model.usersRows2" :key="index1">
                <tr :class="item1.classes" :id="'user-' + (item1.user_id2 ?? '')">
                    <td><template v-if="item1.showIsAgent2"><a :href="item1.adminUsersShowUrl">{{ item1.full_name2 }}</a></template><template v-else> {{ item1.full_name3 }} </template> <template v-if="item1.showHighlight"> <span class="pill green">New</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td>{{ item1.email }}</td>
                    <td><span :class="'pill ' + (item1.isAdmin ?? '')">{{ item1.role }}</span></td>
                    <td>{{ item1.companyName }}</td>
                    <td>{{ item1.all_companies }}</td>
                    <td><span :class="'pill ' + (item1.is_active ?? '')">{{ item1.is_active2 }}</span></td>
                    <td><template v-if="item1.showIsAgent3"><button class="btn" type="submit" :form="'delete-user-' + (item1.user_id3 ?? '')" style="background:#b42318;padding:.3rem .7rem">Delete</button></template></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="7" class="muted">No users found.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>

    <div data-region="deleted" id="deleted-agents">
        <h3 style="margin:1.6rem 0 .3rem">Deleted agents</h3>
        <p class="muted" style="margin:0 0 .6rem">They cannot sign in. Restore gives back the account; reassign their old tickets from the unassigned queue.</p>

        <template v-for="(item1, index1) in model.deletedRows" :key="index1">
            <form :id="'restore-user-' + (item1.user_id4 ?? '')" method="POST" :action="item1.adminUsersRestoreUrl"
                  :data-confirm="'Restore agent ' + (item1.full_name4 ?? '') + '? They can sign in again.'">
                <input type="hidden" name="_token" :value="item1.csrf_token2">
                <input type="hidden" name="_method" value="PATCH">
            </form>
        </template>
        <DataGrid>
            <tr><th>Name</th><th>Email</th><th>Deleted on</th><th data-nosort>Actions</th></tr>
            <template v-if="model.deletedRows2.length"><template v-for="(item1, index1) in model.deletedRows2" :key="index1">
                <tr :id="'deleted-user-' + (item1.user_id5 ?? '')">
                    <td>{{ item1.full_name5 }} <PartialsPinButton :model="item1.pinButton2" /></td>
                    <td>{{ item1.email2 }}</td>
                    <td>{{ item1.formattedDate }}</td>
                    <td><button class="btn" type="submit" :form="'restore-user-' + (item1.user_id6 ?? '')" style="padding:.3rem .7rem">Restore</button></td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="4" class="muted">No deleted agents.</td></tr>
            </template>
        </DataGrid>
    </div>
    </div>

    <ComponentsModal :model="model.modal">
        <AdminUsersFields :model="model.fields" />
    </ComponentsModal>
</template>
