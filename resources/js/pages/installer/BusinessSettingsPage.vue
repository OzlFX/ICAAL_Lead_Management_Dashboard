<script setup>
import { onMounted, reactive, ref } from 'vue';
import { businessSettingsApi } from '@/api/businessSettingsApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import BusinessDetails from '@/components/businesses/BusinessDetails.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Business settings (Installer portal, the business's admins only; the
 * server checks that and always uses the signed-in admin's own business).
 * The sender email (stored as the lead email) is the address emails to
 * clients from the Leads page are sent from, so their replies come back to it.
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
        notice.value = 'The sender email was saved.';
        modal.open = false;
    }
}

onMounted(async () => {
    business.value = (await load.run(() => businessSettingsApi.get())) ?? null;
});
</script>

<template>
    <PageHeader title="Business Settings" :subtitle="business?.businessName ?? ''" />

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="load.error.value" />

    <section v-if="business" class="panel">
        <h2>Business Details</h2>
        <BusinessDetails :business="business" />
        <p class="muted small">A Super Admin can change these details, apart from the sender email.</p>
    </section>

    <section v-if="business" class="panel">
        <h2>Sender Email</h2>
        <p>
            Emails you send to clients from the Leads page are sent from
            {{ business.leadEmail }}<span v-if="!business.customLeadEmail"> (the primary contact email)</span>, so their
            replies come back to it.
        </p>
        <button type="button" class="button" @click="openEdit">Edit sender email</button>
    </section>

    <AppModal :open="modal.open" title="Edit Sender Email" @close="modal.open = false">
        <form class="form-stack" novalidate @submit.prevent="save">
            <FormField
                id="business-lead-email"
                v-model="modal.leadEmail"
                label="Sender email"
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
