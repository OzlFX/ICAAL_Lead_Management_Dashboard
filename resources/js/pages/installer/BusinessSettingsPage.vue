<script setup>
import { onMounted, reactive, ref } from 'vue';
import { businessSettingsApi } from '@/api/businessSettingsApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Business settings (Installer portal, the business's admins only; the
 * server checks that and always uses the signed-in admin's own business).
 * The lead email is where clients' replies to emails sent from the Leads
 * page go.
 */
const business = ref(null);
const notice = ref('');
const load = useRequest();
const saving = useRequest({ visibleFields: ['leadEmail'] });
const modal = reactive({ open: false, leadEmail: '' });

function openEdit() {
    notice.value = '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    modal.leadEmail = business.value.customLeadEmail ?? '';
    modal.open = true;
}

async function save() {
    const updated = await saving.run(() => businessSettingsApi.update({ leadEmail: modal.leadEmail || null }));

    if (updated) {
        business.value = updated;
        notice.value = 'The lead email address was saved.';
        modal.open = false;
    }
}

onMounted(async () => {
    business.value = (await load.run(() => businessSettingsApi.get())) ?? null;
});
</script>

<template>
    <PageHeader title="Business settings" :subtitle="business?.businessName ?? ''" />

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="load.error.value" />

    <section v-if="business" class="panel">
        <h2>Lead emails</h2>
        <p>
            Emails you send to clients from the Leads page come from the site. When a client replies, the reply goes
            to this address.
        </p>
        <dl class="meta">
            <dt>Replies go to</dt>
            <dd>
                {{ business.leadEmail }}
                <span v-if="!business.customLeadEmail" class="muted small">(the primary contact email)</span>
            </dd>
        </dl>
        <button type="button" class="button" @click="openEdit">Edit email address</button>
    </section>

    <section v-if="business" class="panel">
        <h2>Business details</h2>
        <dl class="meta">
            <dt>Business</dt>
            <dd>{{ business.businessName }}</dd>
            <dt>Type</dt>
            <dd>{{ business.type.name }}</dd>
            <dt>Primary contact</dt>
            <dd>{{ business.primaryContactName }} ({{ business.primaryContactEmail }})</dd>
        </dl>
        <p class="muted small">A Super Admin can change these details.</p>
    </section>

    <AppModal :open="modal.open" title="Edit lead email address" @close="modal.open = false">
        <form class="form-stack" novalidate @submit.prevent="save">
            <FormField
                id="business-lead-email"
                v-model="modal.leadEmail"
                label="Email address for replies"
                type="email"
                :placeholder="business?.primaryContactEmail"
                hint="Leave it empty to use the primary contact email."
                :errors="saving.fieldErrors.value.leadEmail"
            />
            <AlertMessage :message="saving.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="saving.loading.value">
                    {{ saving.loading.value ? 'Saving…' : 'Save' }}
                </button>
                <button type="button" class="button" @click="modal.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>
</template>
