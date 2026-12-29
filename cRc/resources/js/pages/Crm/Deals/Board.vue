<script setup>
import '../../../../css/crm.css';
import PartialsFlash from '../../../Components/Flash.vue';
import CrmDealsPipeline from '../../../Components/Crm/Deals/Pipeline.vue';
import CrmDealsMove from '../../../Components/Crm/Deals/Move.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>

    <div class="card">
        <div class="crm-head">
            <h2>Pipeline board</h2>
            <div class="crm-actions"><a class="btn outline" :href="model.crmDealsIndexUrl">Deal list</a></div>
        </div>
        <PartialsFlash :model="model.flash" />
        <template v-if="model.showAny"><div class="error">{{ model.first }}</div></template>
        <CrmDealsPipeline :model="model.pipeline" />

        <div class="board" data-region="board">
            <template v-for="(item1, index1) in model.columnsRows" :key="index1">
                <section class="board-col" :aria-label="item1.stage">
                    <h3><span>{{ item1.stage2 }}</span><span class="muted">{{ item1.count }}</span></h3>
                    <template v-if="item1.dealsRows.length"><template v-for="(item2, index2) in item1.dealsRows" :key="index2">
                        <div class="board-card" :id="'board-deal-' + (item2.crm_deal_id ?? '')">
                            <a :href="item2.crmDealsShowUrl">{{ item2.name }}</a>
                            <div class="muted">{{ item2.name2 }} · {{ item2.amount }} · {{ item2.chance }}%</div>
                            <div class="muted">{{ item2.formattedDate }}<template v-if="item2.showIsAdmin"> · {{ item2.full_name }}</template></div>
                            <div class="crm-actions"><CrmDealsMove :model="item2.move" /></div>
                        </div>
                    </template></template><template v-else>
                        <p class="muted">No deals.</p>
                    </template>
                </section>
            </template>
        </div>
    </div>
</template>
