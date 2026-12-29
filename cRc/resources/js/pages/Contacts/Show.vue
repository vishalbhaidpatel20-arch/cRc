<script setup>
import PartialsFlash from '../../Components/Flash.vue';
import PartialsConversationPanel from '../../Components/ConversationPanel.vue';
import PartialsConversationList from '../../Components/ConversationList.vue';
import ContactsReach from '../../Components/Contacts/Reach.vue';
import ComponentsModal from '../../Components/Modal.vue';
import ContactsFields from '../../Components/Contacts/Fields.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <PartialsFlash :model="model.flash" />
    <div class="card">
        <div class="contact-grid">
            <aside data-region="contact-side">
                <div class="prof-hero">
                    <div class="prof-banner"></div>
                    <div class="avatar xl">{{ model.initials }}</div>
                    <div class="prof-name">{{ model.full_name }}</div>
                    <div class="muted">{{ model.position }}</div>
                    <div class="hist-tags" style="justify-content:center">
                        <template v-if="model.showIsPrimary"><span class="pill green">Main contact</span></template>
                        <template v-if="model.showIsActive"><span class="pill late">Inactive</span></template>
                    </div>
                    <div class="prof-quick">
                        <template v-if="model.showPhone"><a :href="'tel:' + (model.phone ?? '')" :data-call-log="model.is_active">Call</a></template>

                        <a :href="'mailto:' + (model.email ?? '')" :data-modal="model.is_active2">Email</a>
                        <template v-if="model.showWhatsappNo"><a :href="'https://wa.me/' + (model.whatsapp_no ?? '')" target="_blank" rel="noopener">WhatsApp</a></template>
                    </div>
                </div>

                <div class="prof-body">
                <dl class="kv">
                    <dt>Company</dt><dd><a :href="model.companiesShowUrl">{{ model.name }}</a></dd>
                    <dt>Business</dt><dd>{{ model.business_name }}</dd>
                    <dt>Department</dt><dd>{{ model.department }}</dd>
                    <dt>Phone</dt><dd>{{ model.phone2 }}</dd>
                    <dt>WhatsApp</dt><dd>{{ model.whatsapp_no2 }}</dd>
                    <dt>Email</dt><dd>{{ model.email2 }}</dd>
                    <dt>Role</dt><dd>{{ model.product_role }}</dd>
                    <dt>Prefers</dt><dd>{{ model.prefers }}</dd>
                    <dt>Last contact</dt><dd>{{ model.formattedDate }}</dd>
                </dl>

                <div class="prof-label">Uses these modules</div>
                <div class="hist-tags" style="margin:0 0 1rem">
                    <template v-if="model.modulesRows.length"><template v-for="(item1, index1) in model.modulesRows" :key="index1"><span class="pill teal">{{ item1.name }}</span>
                    </template></template><template v-else><span class="muted" style="font-size:.9rem">None recorded</span></template>
                </div>

                <template v-if="model.showIsAdmin">
                    <a class="btn outline block" id="edit-contact-link" data-modal="contact-edit-modal" :href="model.contactsEditUrl">Edit contact</a>
                    <form method="POST" :action="model.contactsActiveUrl" style="margin-top:.5rem">
                        <input type="hidden" name="_token" :value="model.csrf_token"> <input type="hidden" name="_method" value="PATCH">
                        <button class="btn outline block" type="submit">{{ model.is_active3 }}</button>
                    </form>
                </template>
                <a class="btn block" style="margin-top:.5rem" :href="model.ticketsIndexUrl">+ New ticket</a>
                </div>
            </aside>

            <section>
                <div data-region="log">
                <template v-if="model.showIsActive2">
                    <PartialsConversationPanel :model="model.conversationPanel" />
                </template>
                </div>

                <div data-region="conversations">
                <div class="hist-head" id="conversations">
                    <h3>Conversation history</h3>
                    <span class="muted">{{ model.interactionCount }} {{ model.interactionCount2 }}</span>
                </div>
                <PartialsConversationList :model="model.conversationList" />
                <template v-if="model.showInteractionCount">
                    <p style="margin-top:.8rem"><a :href="model.interactionsIndexUrl">See all {{ model.interactionCount3 }} conversations with {{ model.full_name2 }}</a></p>
                </template>
                </div>
            </section>
        </div>
    </div>

    <template v-if="model.showIsActive3">
        <ContactsReach :model="model.reach" />
    </template>

    <template v-if="model.showIsAdmin2">
        <ComponentsModal :model="model.modal">
            <ContactsFields :model="model.fields" />
        </ComponentsModal>
    </template>
</template>
