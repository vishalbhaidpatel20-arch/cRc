<script setup>
import ComponentsModal from '../../Components/Modal.vue';
import ContactsReachAbout from '../../Components/Contacts/ReachAbout.vue';
import { ref } from 'vue';

const props = defineProps({ model: { type: Object, required: true } });
const subject = ref(props.model.subject);
const message = ref(props.model.message2);

function resetDraft(event) {
    const dialog = event.target;
    dialog.querySelector('form').reset();
    dialog.querySelectorAll('.error').forEach(error => { error.hidden = true; });
    if (dialog.id === 'email-modal') {
        subject.value = '';
        message.value = '';
    }
}

function applyTemplate(event) {
    const field = event.target;
    const option = field.selectedOptions[0];
    if (!option.value) return;
    subject.value = option.dataset.subject || '';
    message.value = option.dataset.body || '';
    if (option.dataset.topic) field.form.elements.topic.value = option.dataset.topic;
}
</script>

<template>
    <ComponentsModal :model="model.modal" @close="resetDraft">
        <input type="hidden" name="channel" value="call">
        <input type="hidden" name="direction" value="outbound">
        <ContactsReachAbout :model="model.reachAbout" />
        <label for="call-summary">What did you discuss?</label>
        <textarea id="call-summary" name="summary" rows="4" required maxlength="5000" :value="model.summary"></textarea>
        <template v-if="model.showInputModal"><template v-if="model.errorSummary"><div class="error">{{ model.message }}</div></template> </template>
    </ComponentsModal>

    <ComponentsModal :model="model.modal2" @close="resetDraft">
        <div class="muted" style="margin-bottom:.6rem">To: {{ model.full_name }} &lt;{{ model.email }}&gt;</div>
        <template v-if="model.showIsNotEmpty">
            <select aria-label="Insert email template" data-mail-template @change="applyTemplate">
                <option value="">Insert email template...</option>
                <template v-for="(item1, index1) in model.emailRows" :key="index1">
                    <option :value="item1.template_id" :data-subject="item1.subject"
                            :data-body="item1.body" :data-topic="item1.category">{{ item1.name }}</option>
                </template>
            </select>
        </template>
        <label for="email-subject">Subject</label>
        <input id="email-subject" name="subject" required maxlength="200" v-model="subject">
        <label for="email-message">Message</label>
        <textarea id="email-message" name="message" rows="7" required maxlength="4500" v-model="message"></textarea>
        <template v-if="model.showInputModal2">
            <template v-if="model.errorSubject"><div class="error">{{ model.message3 }}</div></template>
            <template v-if="model.errorMessage"><div class="error">{{ model.message4 }}</div></template>
        </template>
        <ContactsReachAbout :model="model.reachAbout2" />
    </ComponentsModal>
</template>
