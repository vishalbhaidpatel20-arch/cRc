<script setup>
defineProps({ prefix: { type: String, default: '' }, model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.showIsAgent">
        <p class="muted" style="margin:0 0 .6rem;font-size:.85rem">An admin has to approve changes to these details. A new password works straight away.</p>
    </template>
    <label :for="prefix + 'profile-photo'">Photo (PNG, JPG or WebP, at most 2 MB)</label>
    <input :id="prefix + 'profile-photo'" name="photo" type="file" accept="image/png,image/jpeg,image/webp">
    <template v-if="model.errorPhoto"><div class="error">{{ model.message }}</div></template>
    <template v-if="model.showPhotoPath">
        <label style="display:flex;gap:.4rem;align-items:center;margin-bottom:.6rem"><input type="checkbox" name="remove_photo" value="1" style="width:auto;margin:0"> Remove my photo</label>
    </template>
    <template v-for="(item1, index1) in model.profileFields" :key="index1">
        <label :for="prefix + 'profile-' + (item1.name ?? '')">{{ item1.label }}</label>
        <input :id="prefix + 'profile-' + (item1.name2 ?? '')" :name="item1.name3" :type="item1.type" :maxlength="item1.max" :required="item1.required" :value="item1.inputValue">
        <template v-if="item1.errorName"><div class="error">{{ item1.message }}</div></template>
    </template>

    <h4 style="margin:.6rem 0 .3rem">Change password</h4>
    <p class="muted" style="margin:0 0 .5rem;font-size:.85rem">Leave empty to keep your password. At least 8 characters.</p>
    <label :for="prefix + 'profile-password'">New password</label>
    <input :id="prefix + 'profile-password'" name="password" type="password" minlength="8" autocomplete="new-password">
    <template v-if="model.errorPassword"><div class="error">{{ model.message2 }}</div></template>
    <label :for="prefix + 'profile-password-confirm'">New password again</label>
    <input :id="prefix + 'profile-password-confirm'" name="password_confirmation" type="password" autocomplete="new-password">

    <label :for="prefix + 'profile-current'">Current password (only to change email or password)</label>
    <input :id="prefix + 'profile-current'" name="current_password" type="password" autocomplete="current-password">
    <template v-if="model.errorCurrentPassword"><div class="error">{{ model.message3 }}</div></template>
</template>
