<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.itemsRows.length"><template v-for="(item1, index1) in model.itemsRows" :key="index1">

        <a :class="'bell-item mod-' + (item1.module ?? '') + ' ' + (item1.read_at ?? '')" :href="item1.open">
            <span :class="'bell-tag mod-' + (item1.module2 ?? '') + ' ' + (item1.kind ?? '')">{{ item1.module3 }}{{ item1.tag }}</span>
            <span class="bell-text">{{ item1.text }}</span>
            <template v-if="item1.showDetail"><span class="bell-detail">{{ item1.detail }}</span></template>
            <span class="bell-time" :title="item1.formattedDate">{{ item1.diffForHumans }}</span>
        </a>
    </template></template><template v-else>
        <div class="bell-empty">No notifications yet.</div>
    </template>
</template>
