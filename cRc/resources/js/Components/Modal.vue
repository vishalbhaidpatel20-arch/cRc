<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <dialog :id="model.id" :class="'modal fm ' + (model.wide ?? '')" :aria-labelledby="(model.id2 ?? '') + '-title'" :data-open="model.shouldOpen">
        <form method="POST" :action="model.action" class="f" data-modal-form enctype="multipart/form-data">
            <input type="hidden" name="_token" :value="model.csrf_token">
            <template v-if="model.showMethod"> <input type="hidden" name="_method" :value="model.method"> </template>
            <input type="hidden" name="_modal" :value="model.marker">
            <div class="modal-head fm-head">
                <span class="fm-ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" v-html="model.kind"></svg></span>
                <div class="fm-ttl">
                    <h3 :id="(model.id3 ?? '') + '-title'">{{ model.title }}</h3>
                    <p>{{ model.note }}</p>
                </div>
                <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
            </div>

            <div class="fm-body">
                <slot />
            </div>

            <div class="modal-foot">
                <button type="button" class="btn outline" data-close>Cancel</button>
                <button type="submit" class="btn" data-submit>{{ model.submit }}</button>
            </div>
        </form>
    </dialog>
</template>
