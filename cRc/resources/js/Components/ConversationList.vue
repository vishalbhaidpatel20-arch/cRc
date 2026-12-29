<script setup>
import PartialsChannelIcon from '../Components/ChannelIcon.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.interactionsRows.length"><template v-for="(item1, index1) in model.interactionsRows" :key="index1">
        <div class="hist-item">
            <div class="hist-icon"><PartialsChannelIcon :model="item1.channelIcon" /></div>
            <div style="flex:1;min-width:0">
                <div class="hist-top">
                    <strong>{{ item1.channel }}, {{ item1.direction }}<template v-if="item1.showContact"> <span class="muted" style="font-weight:400">&middot; {{ item1.full_name }}</span></template></strong>
                    <span class="muted" style="white-space:nowrap" :title="item1.formattedDate">{{ item1.whenLabel }}</span>
                </div>
                <div style="white-space:pre-wrap;overflow-wrap:anywhere">{{ item1.summary }}</div>
                <div class="hist-tags">
                    <span :class="'pill ' + (item1.topic ?? '')">{{ item1.topic2 }}</span>
                    <template v-if="item1.showTicket">
                        <template v-if="item1.showTicket">
                            <a class="pill" :href="item1.ticketsShowUrl">{{ item1.ticket_no }}</a>
                        </template><template v-else-if="item1.showTicketId">
                            <span class="pill">another agent's ticket</span>
                        </template>
                    </template>
                    <span class="muted" style="font-size:.8rem">by {{ item1.full_name2 }}</span>
                </div>
            </div>
        </div>
    </template></template><template v-else>
        <p class="muted" style="margin:1rem 0">No conversations logged yet.</p>
    </template>
</template>
