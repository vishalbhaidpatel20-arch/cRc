<script setup>
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import ComponentsModal from '../Modal.vue';

const props = defineProps({
    formType: { type: String, required: true },
    initial: { type: Object, default: null },
});

const fieldKeys = {
    accounts: 'fields',
    campaigns: 'fields2',
    contacts: 'fields3',
    deals: 'fields4',
};

const formComponents = {
    accounts: defineAsyncComponent(() => import('./Accounts/Fields.vue')),
    campaigns: defineAsyncComponent(() => import('./Campaigns/Fields.vue')),
    contacts: defineAsyncComponent(() => import('./Contacts/Fields.vue')),
    deals: defineAsyncComponent(() => import('./Deals/Fields.vue')),
};

const page = usePage();
const active = ref(normalize(props.initial));
const loading = ref(false);
const editError = ref('');

const fieldsComponent = computed(() => formComponents[active.value?.formType]);

function normalize(model) {
    if (!model) {
        return null;
    }

    const fields = model.fields ?? model[fieldKeys[model.formType]];
    if (!model.modal || !fields || !formComponents[model.formType]) {
        throw new Error('The edit form response is incomplete.');
    }

    return { formType: model.formType, modal: model.modal, fields };
}

async function loadEditForm(url) {
    if (loading.value) {
        return;
    }

    loading.value = true;
    editError.value = '';

    try {
        const headers = {
            Accept: 'text/html, application/xhtml+xml',
            'X-Requested-With': 'XMLHttpRequest',
            'X-Inertia': 'true',
        };
        if (page.version) {
            headers['X-Inertia-Version'] = page.version;
        }

        const response = await fetch(url, { credentials: 'same-origin', headers });
        const location = response.headers.get('X-Inertia-Location');
        if (response.status === 409 && location) {
            window.location.assign(location);
            return;
        }
        if (!response.ok) {
            throw new Error(`Edit form request failed with status ${response.status}.`);
        }

        const result = await response.json();
        if (result.component !== 'Crm/RecordForm') {
            throw new Error('The edit route returned an unexpected page.');
        }

        const editModel = normalize(result.props?.model);
        if (editModel.formType !== props.formType) {
            throw new Error('The edit route returned a form for a different record type.');
        }
        active.value = editModel;

        await nextTick();
        const dialog = document.getElementById(active.value.modal.id);
        if (!(dialog instanceof HTMLDialogElement)) {
            throw new Error('The edit dialog could not be mounted.');
        }
        if (!dialog.open) {
            dialog.showModal();
        }
    } catch (failure) {
        console.error('Unable to load the CRM edit form.', failure);
        editError.value = 'Could not load the edit form. Reload the page and try again.';
    } finally {
        loading.value = false;
    }
}

function handleEditRequest(event) {
    if (event.detail?.formType === props.formType) {
        void loadEditForm(event.detail.url);
    }
}

onMounted(() => document.addEventListener('crm:edit-modal', handleEditRequest));
onBeforeUnmount(() => document.removeEventListener('crm:edit-modal', handleEditRequest));
watch(() => props.initial, (initial) => {
    active.value = normalize(initial);
});
</script>

<template>
    <p v-if="loading" class="muted" role="status">Loading edit form...</p>
    <p v-if="editError" class="error" role="alert">{{ editError }}</p>
    <ComponentsModal v-if="active" :model="active.modal">
        <component :is="fieldsComponent" :key="active.modal.action" :model="active.fields" />
    </ComponentsModal>
</template>
