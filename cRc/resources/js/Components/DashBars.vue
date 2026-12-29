<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.showSum">
        <p class="muted" style="margin:.8rem 0 0">{{ model.empty }}</p>
    </template><template v-else>
        <div class="dbars">
            <template v-for="(item1, index1) in model.detailRows" :key="index1">

                <component :is="item1.tag" class="dbar" :href="item1.href">
                    <span class="dbar-label">{{ item1.label }}</span>
                    <span class="dbar-track"><span class="dbar-fill" :style="'width:' + (item1.max ?? '') + '%;background:' + (item1.color ?? '')"></span></span>
                    <span class="dbar-n">{{ item1.value }}</span>
                </component>
            </template>
        </div>
    </template>
</template>
