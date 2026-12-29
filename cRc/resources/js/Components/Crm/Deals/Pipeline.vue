<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="crm-stats" data-region="pipeline">
        <template v-for="(item1, index1) in model.stagesRows" :key="index1">
            <div class="crm-stat"><span>{{ item1.stage }} · {{ item1.count }}</span><b>{{ item1.amount }}</b><span>weighted {{ item1.weighted }}</span></div>
        </template>
        <div class="crm-stat"><span>Won / lost</span><b>{{ model.won }} / {{ model.lost }}</b><span>win rate {{ model.win_rate }}</span></div>
    </div>
</template>
