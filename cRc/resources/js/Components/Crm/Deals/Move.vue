<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.canDeal">
        <template v-for="(item1, index1) in model.nextStagesRows" :key="index1">
            <template v-if="item1.showNext">
                <form method="POST" :action="item1.crmDealsStageUrl" class="f" style="display:inline-flex;gap:.3rem;align-items:center;flex-wrap:wrap">
                    <input type="hidden" name="_token" :value="item1.csrf_token">
                    <input type="hidden" name="stage" value="lost">
                    <input name="lost_reason" placeholder="Why lost?" required maxlength="255" style="max-width:10rem;margin:0" aria-label="Lost reason">
                    <button class="btn light" type="submit">Lost</button>
                </form>
            </template><template v-else>
                <form method="POST" :action="item1.crmDealsStageUrl2">
                    <input type="hidden" name="_token" :value="item1.csrf_token2">
                    <input type="hidden" name="stage" :value="item1.next">
                    <button :class="'btn ' + (item1.next2 ?? '')" type="submit">{{ item1.next3 }}</button>
                </form>
            </template>
        </template>
    </template>
</template>
