<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <nav class="crm-cards" aria-label="By status" data-region="status-cards">
        <template v-for="(item1, index1) in model.cardsRows" :key="index1">
            <a :href="item1.url" :class="item1.classes" :aria-current="item1.on">
                <span>{{ item1.label }}</span>
                <b>{{ item1.formattedCount }}</b>
                <dl v-if="item1.metrics" class="ticket-metrics">
                    <template v-for="(count, label) in item1.metrics" :key="label">
                        <dt>{{ label }}</dt><dd>{{ count }}</dd>
                    </template>
                </dl>
            </a>
        </template>
    </nav>
</template>

<style>

    .crm-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.7rem;margin-bottom:1rem}
    .crm-card{--t:#5B4BDB;display:block;background:#fff;border:1px solid #e6e8ee;border-left:4px solid var(--t);border-radius:12px;padding:.65rem .85rem;color:inherit;text-decoration:none;min-width:0;transition:box-shadow .15s,transform .15s}
    .crm-card:hover{box-shadow:0 4px 14px rgba(20,20,60,.08);transform:translateY(-1px)}
    .crm-card.on{box-shadow:0 0 0 2px var(--t)}
    .crm-card span{display:block;font-size:.8rem;color:#52606d;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .crm-card b{display:block;font-size:1.45rem;line-height:1.3;color:var(--t)}
    .t-all{--t:#3e4c59}.t-new{--t:#d9480f}.t-blue{--t:#1d6fc4}.t-violet{--t:#7048e8}.t-green{--t:#0b7a4b}.t-red{--t:#c92a2a}.t-grey{--t:#7b8794}.t-amber{--t:#b26b00}
</style>
