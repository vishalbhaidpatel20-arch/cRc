<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <nav id="crumbs" class="crumbs" aria-label="You are here" data-sync><template v-if="model.showTrail"><ol><li><a :href="model.homeRoute">Dashboard</a></li><template v-for="(item1, index1) in model.trailRows" :key="index1"><li><template v-if="item1.showLast"><span aria-current="page">{{ item1.label }}</span></template><template v-else-if="item1.showUrl"><a :href="item1.url">{{ item1.label2 }}</a></template><template v-else><span>{{ item1.label3 }}</span></template></li></template></ol></template></nav>
</template>
