<script setup>
import DataGrid from '../../Components/DataGrid.vue';
import PartialsPinButton from '../../Components/PinButton.vue';
import PartialsPager from '../../Components/Pager.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div hidden data-no-footer></div>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Notifications</h2>
            <form method="POST" :action="model.notificationsReadUrl">
                <input type="hidden" name="_token" :value="model.csrf_token">
                <button class="btn outline" type="submit">Mark all as read</button>
            </form>
        </div>

    <div data-region="results">
        <DataGrid>
            <tr><th>Status</th><th>Type</th><th data-flex="4">Notification</th><th>When</th></tr>

            <template v-if="model.notificationsRows.length"><template v-for="(item1, index1) in model.notificationsRows" :key="index1">

                <tr :id="'notification-' + (item1.id ?? '')">
                    <td><template v-if="item1.showReadAt"><span class="pill done">Read</span></template><template v-else><span class="pill green">New</span></template> <PartialsPinButton :model="item1.pinButton" /></td>
                    <td><span :class="'bell-tag mod-support ' + (item1.kind ?? '')">{{ item1.tag }}</span></td>
                    <td><a :href="item1.notificationsOpenUrl">{{ item1.text }}</a><template v-if="item1.showDetail"> <span class="muted">({{ item1.detail }})</span></template></td>
                    <td class="muted" :title="item1.formattedDate">{{ item1.diffForHumans }}</td>
                </tr>
            </template></template><template v-else>
                <tr><td colspan="4" class="muted">No notifications yet.</td></tr>
            </template>
        </DataGrid>
        <PartialsPager :model="model.pager" />
    </div>
    </div>
</template>
