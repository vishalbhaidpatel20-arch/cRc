<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import PartialsUserAvatar from '../../Components/UserAvatar.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card" style="max-width:44rem">
        <h2 style="margin:0">Profile requests</h2>
        <p class="muted" style="margin:.3rem 0 0">Agents' profiles change only when you approve.</p>
        <PartialsFlash :model="model.flash" />

        <div data-region="requests">
            <template v-if="model.requestsRows.length"><template v-for="(item1, index1) in model.requestsRows" :key="index1">
                <div class="pr" :id="'request-' + (item1.request_id ?? '')">
                    <div class="pr-head">
                        <a :href="item1.adminUsersShowUrl"><b>{{ item1.full_name }}</b></a>
                        <span class="muted" style="font-size:.82rem">{{ item1.diffForHumans }}</span>
                    </div>
                    <template v-for="(item2, index2) in item1.proposedRows" :key="index2">
                        <div class="pr-row">
                            <b>{{ item2.field }}</b>
                            <template v-if="item2.showField">
                                <span class="pr-photos">
                                    <PartialsUserAvatar :model="item2.userAvatar" /> &rarr;
                                    <template v-if="item2.showValue"><span class="avatar has-photo"><img :src="item2.adminProfileRequestsPhotoUrl" alt="Requested photo"></span></template><template v-else><span class="pr-new">remove the photo</span></template>
                                </span>
                            </template><template v-else>
                                <span><span class="pr-old">{{ item2.field2 }}</span> &rarr; <span class="pr-new">{{ item2.value }}</span></span>
                            </template>
                        </div>
                    </template>
                    <div class="pr-actions">
                        <form method="POST" :action="item1.adminProfileRequestsApproveUrl">
                            <input type="hidden" name="_token" :value="item1.csrf_token">
                            <button class="btn" type="submit">Approve</button>
                        </form>
                        <form method="POST" :action="item1.adminProfileRequestsRejectUrl">
                            <input type="hidden" name="_token" :value="item1.csrf_token2">
                            <button class="btn outline" type="submit">Reject</button>
                        </form>
                    </div>
                </div>
            </template></template><template v-else>
                <p class="muted" style="margin-top:1rem">No requests are waiting.</p>
            </template>
        </div>
    </div>
</template>

<style>

    .pr{border:1px solid #e8eaf0;border-radius:12px;padding:.8rem 1rem;margin-top:.8rem}
    .pr-head{display:flex;justify-content:space-between;gap:.6rem;flex-wrap:wrap;align-items:baseline}
    .pr-row{display:grid;grid-template-columns:110px minmax(0,1fr);gap:.2rem .8rem;padding:.4rem 0;border-bottom:1px solid #eef0f6;overflow-wrap:anywhere}
    .pr-row b{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:#7b8794}
    .pr-old{text-decoration:line-through;color:#7b8794}
    .pr-new{font-weight:700;color:#1c7a50}
    .pr-photos{display:flex;align-items:center;gap:.6rem}
    .pr-actions{display:flex;gap:.5rem;margin-top:.7rem;flex-wrap:wrap}
</style>
