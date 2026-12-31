<script setup>
import { computed, ref } from 'vue';

const props = defineProps({ model: { type: Object, required: true } });
const ticketId = ref(props.model.ticketChoicesRows?.find(row => row.selected5)?.ticket_id ?? '');
const ticket = computed(() => props.model.ticketChoicesRows?.find(row => row.ticket_id === ticketId.value));
const options = computed(() => {
    const choices = props.model.currentStatusRows ?? [];
    if (!props.model.showTicketChoices) return choices;
    const allowed = ticket.value?.nextStatuses.split(',') ?? [];
    return choices.filter(row => allowed.includes(row.s));
});
const subject = ref(props.model.showSubject ? props.model.subject : '');
const body = ref(props.model.body);

function applyTemplate(event) {
    const picker = event.target;
    const choice = props.model.templatesRows.find(row => String(row.template_id) === picker.value);
    subject.value = choice?.subject ?? '';
    if (!choice) return;
    body.value = choice.body;
    const fields = picker.form.elements;
    if (choice.channel) fields.channel.value = choice.channel;
    if (choice.category) fields.topic.value = choice.category;
    fields.direction.value = 'outbound';
}
</script>

<template>
    <div id="log-conversation" class="log-panel">
        <h3>Log a conversation</h3>

        <form method="POST" :action="model.action">
            <input type="hidden" name="_token" :value="model.csrf_token">

            <div class="row3">
                <div>
                    <label for="conversation-channel">Channel</label>
                    <select id="conversation-channel" name="channel" aria-label="Channel">
                        <template v-for="(item1, index1) in model.channels" :key="index1">
                            <option :value="item1.ch" :selected="item1.selected">{{ item1.ch2 }}</option>
                        </template>
                    </select>
                </div>
                <div>
                    <label for="conversation-direction">Direction</label>
                    <select id="conversation-direction" name="direction" aria-label="Direction">
                        <template v-for="(item1, index1) in model.directions" :key="index1">
                            <option :value="item1.d" :selected="item1.selected2">{{ item1.d2 }}</option>
                        </template>
                    </select>
                </div>
                <div>
                    <label for="conversation-topic">Topic</label>
                    <select id="conversation-topic" name="topic" aria-label="Topic">
                        <template v-for="(item1, index1) in model.topics" :key="index1">
                            <option :value="item1.tp" :selected="item1.selected3">Topic: {{ item1.tp2 }}</option>
                        </template>
                    </select>
                </div>
            </div>
            <template v-for="(item1, index1) in model.topicRows" :key="index1"><template v-if="item1.errorF"><div class="error">{{ item1.message }}</div></template> </template>

            <div class="log-two">
                <template v-if="model.showContactChoices">
                    <div>
                        <label for="contact_id">Spoke with</label>
                        <select id="contact_id" name="contact_id" required>
                            <template v-for="(item1, index1) in model.contactChoicesRows" :key="index1">
                                <option :value="item1.contact_id" :selected="item1.selected4">{{ item1.full_name }}</option>
                            </template>
                        </select>
                        <template v-if="model.errorContactId"><div class="error">{{ model.message }}</div></template>
                    </div>
                </template>

                <template v-if="model.showTicketChoices">
                    <div>
                        <label for="ticket_id">About ticket (optional)</label>
                        <select v-model="ticketId" id="ticket_id" name="ticket_id">
                            <option value="">No ticket</option>
                            <template v-for="(item1, index1) in model.ticketChoicesRows" :key="index1">
                                <option :value="item1.ticket_id" :data-status="item1.status" :data-next="item1.nextStatuses">{{ item1.ticket_no }}: {{ item1.title }}</option>
                            </template>
                        </select>
                        <template v-if="model.errorTicketId"><div class="error">{{ model.message2 }}</div></template>
                    </div>
                </template>

                <template v-if="model.showTicketChoices2">
                    <div>
                        <label for="ticket_status">Ticket status</label>
                        <select :key="ticketId" :disabled="model.showTicketChoices && !ticket" id="ticket_status" name="ticket_status">
                            <option value="">{{ ticket ? 'Keep as ' + ticket.status : model.currentStatus }}</option>

                            <template v-for="(item1, index1) in options" :key="index1">
                                <option :value="item1.s" :selected="item1.selected6">{{ item1.s2 }}</option>
                            </template>
                        </select>
                        <template v-if="model.errorTicketStatus"><div class="error">{{ model.message3 }}</div></template>
                    </div>

                </template>
            </div>

            <label for="tpl-picker">Message template</label>
            <select id="tpl-picker" @change="applyTemplate" aria-label="Insert message template">
                <option value="">Insert message template...</option>
                <template v-for="(item1, index1) in model.templatesRows" :key="index1">
                    <option :value="item1.template_id"
                            :data-body="item1.body"
                            :data-subject="item1.subject"
                            :data-channel="item1.channel"
                            :data-topic="item1.category"
                            :selected="item1.selected7">{{ item1.name }} ({{ item1.channel2 }})</option>
                </template>
            </select>
            <div id="tpl-subject" class="muted" style="font-size:.85rem;margin-top:.3rem"><template v-if="subject">Email subject: {{ subject }}</template></div>

            <label for="conversation-summary">Conversation notes</label>
            <textarea id="conversation-summary" name="summary" rows="4" required placeholder="What did you discuss?" v-model="body"></textarea>
            <template v-if="model.errorSummary"><div class="error">{{ model.message4 }}</div></template>

            <details style="margin-top:.5rem">
                <summary class="muted" style="cursor:pointer;font-size:.85rem">Set a different time (default: now)</summary>
                <input name="interaction_at" type="datetime-local" :value="model.interaction_at" style="margin-top:.4rem;width:auto">
            </details>
            <template v-if="model.errorInteractionAt"><div class="error">{{ model.message5 }}</div></template>

            <div class="log-foot">
                <button class="btn" type="submit">Save log</button>
            </div>
        </form>

    </div>
</template>
