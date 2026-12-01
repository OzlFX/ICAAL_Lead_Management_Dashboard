<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { businessesApi } from '@/api/businessesApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import BusinessFormFields from '@/components/businesses/BusinessFormFields.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Businesses page (Management portal, Super Admins only; the server checks
 * that on every request). Add and edit open a popup.
 */
const TEXT_FIELDS = ['businessName', 'primaryContactName', 'primaryContactEmail', 'phone', 'address', 'postcode'];

const businesses = ref([]);
const types = ref([]);
const notice = ref('');

const list = useRequest();
const saving = useRequest({ visibleFields: [...TEXT_FIELDS, 'typeId'] });

const modal = reactive({ open: false, business: null, form: {} });
const modalTitle = computed(() => (modal.business ? `Edit ${modal.business.businessName}` : 'Add a business'));

async function load() {
    const result = await list.run(() => businessesApi.list());

    if (result) {
        businesses.value = result.data;
        types.value = result.meta.types;
    }
}

function open(business = null) {
    notice.value = '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    modal.business = business;
    modal.form = {
        ...Object.fromEntries(TEXT_FIELDS.map((field) => [field, business?.[field] ?? ''])),
        typeId: business ? String(business.type.id) : '',
    };
    modal.open = true;
}

async function save() {
    const details = { ...modal.form, typeId: modal.form.typeId ? Number(modal.form.typeId) : null };
    const saved = await saving.run(() =>
        modal.business ? businessesApi.update(modal.business.id, details) : businessesApi.create(details),
    );

    if (saved) {
        notice.value = `${saved.businessName} was ${modal.business ? 'updated' : 'added'}.`;
        modal.open = false;
        await load();
    }
}

onMounted(load);
</script>

<template>
    <PageHeader title="Businesses" subtitle="The installer businesses users can be assigned to.">
        <template #actions>
            <button type="button" class="button" @click="open()">Add business</button>
        </template>
    </PageHeader>

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="list.error.value" />

    <section class="panel">
        <p v-if="list.loading.value && !businesses.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!businesses.length" message="No businesses yet." />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">Business</th>
                    <th scope="col">Type</th>
                    <th scope="col">Primary contact</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Address</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="business in businesses" :key="business.id">
                    <td>{{ business.businessName }}</td>
                    <td>{{ business.type.name }}</td>
                    <td>
                        {{ business.primaryContactName }}<br />
                        <span class="muted small">{{ business.primaryContactEmail }}</span>
                    </td>
                    <td>{{ business.phone }}</td>
                    <td class="pre-line">{{ business.address }}<br />{{ business.postcode }}</td>
                    <td class="table-actions">
                        <button type="button" class="button button-secondary" @click="open(business)">Edit</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <AppModal :open="modal.open" :title="modalTitle" @close="modal.open = false">
        <form class="form-stack" novalidate @submit.prevent="save">
            <BusinessFormFields v-model="modal.form" :types="types" :errors="saving.fieldErrors.value" />
            <AlertMessage :message="saving.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="saving.loading.value">
                    {{ saving.loading.value ? 'Saving…' : modal.business ? 'Save changes' : 'Add business' }}
                </button>
                <button type="button" class="button" @click="modal.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>
</template>
