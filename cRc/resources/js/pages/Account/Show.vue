<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import PartialsUserAvatar from '../../Components/UserAvatar.vue';
import AccountFields from '../../Components/Account/Fields.vue';
defineProps({ model: { type: Object, required: true }, popup: Boolean });
</script>

<template>
    <PartialsFlash :model="model.flash" />
    <div class="me">
        <div data-region="profile">
            <div class="card">
                <div class="prof-hero">
                    <div class="prof-banner"></div>
                    <PartialsUserAvatar :model="model.userAvatar" />
                    <div class="prof-name">{{ model.full_name }}</div>
                    <div class="muted">{{ model.designation }}</div>
                    <div class="muted" data-region="company">{{ model.companyName }}</div>
                    <div class="hist-tags" style="justify-content:center"><span class="pill query">{{ model.role }}</span></div>
                </div>
                <div class="prof-body">
                    <template v-if="model.showPending">
                        <div class="waiting">
                            <b>Waiting for admin approval</b>
                            <template v-for="(item1, index1) in model.proposedRows" :key="index1">
                                <div>{{ item1.field }}: <strong>{{ item1.field2 }}</strong></div>
                            </template>
                            <form method="POST" :action="model.accountRequestCancelUrl">
                                <input type="hidden" name="_token" :value="model.csrf_token">
                                <input type="hidden" name="_method" value="DELETE">
                                <button class="btn outline" type="submit">Cancel request</button>
                            </form>
                        </div>
                    </template>

                    <form method="POST" :action="model.accountUpdateUrl" class="f" enctype="multipart/form-data">
                        <input type="hidden" name="_token" :value="model.csrf_token2">
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="_modal" value="profile-edit">
                        <AccountFields :model="model.fields" :prefix="popup ? 'popup-' : ''" />
                        <button class="btn block" type="submit">{{ model.isAgent }}</button>
                    </form>
                </div>
            </div>
        </div>

        <a v-if="popup && model.showIsAgent" :href="model.accountDestroyUrl">Delete my account...</a>
        <template v-else-if="model.showIsAgent">
            <div class="card danger">
                <h3 style="margin:0 0 .4rem;color:#b42318">Delete my account</h3>
                <p style="margin:0 0 .6rem">
                    This signs you out and you can no longer sign in; only an admin can restore your account.
                    Your past conversations and ticket history stay in the log under your name,
                    and the tickets you still hold go back to the unassigned queue for an admin to hand out.
                </p>

                <form method="POST" :action="model.accountDestroyUrl" data-no-ajax
                      data-confirm="Delete your account? You will be signed out and only an admin can restore it.">
                    <input type="hidden" name="_token" :value="model.csrf_token3">
                    <input type="hidden" name="_method" value="DELETE">
                    <label for="account-password">Type your password to confirm</label>
                    <input id="account-password" type="password" name="password" required autocomplete="current-password" style="display:block;margin:.3rem 0 .4rem;max-width:18rem">
                    <template v-if="model.showModal"><template v-if="model.errorPassword"><div class="error" style="color:#b42318;margin-bottom:.4rem">{{ model.message }}</div></template> </template>
                    <button class="btn" type="submit" style="background:#b42318">Delete my account</button>
                </form>
            </div>
        </template>
    </div>
</template>
