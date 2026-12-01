<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import { truncate } from '@/utils/truncate';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/FormField.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Leads page, shared by every portal. The server decides which enquiries
 * are listed (and may be emailed): Management sees all of them, an installer
 * sees the ones whose home improvement is their business's type.
 *
 * Each row shows an extract of the message; clicking the lead opens a popup
 * with its full details and a box to email the client through the site.
 */
const MESSAGE_EXTRACT = 55;
const MAX_EMAIL = 5000;

const route = useRoute();
const portal = computed(() => route.meta.portal);
const leads = ref([]);
const meta = ref(null);
const { loading, error, run } = useRequest();

const details = reactive({ open: false, lead: null, message: '', sent: '' });
const sending = useRequest({ visibleFields: ['message'] });

const subtitle = computed(() => {
    if (!meta.value) {
        return '';
    }

    if (meta.value.seesEverything) {
        return 'Every enquiry sent through the enquiry form, newest first. Click a lead to see it in full.';
    }

    return meta.value.homeImprovement
        ? `${meta.value.homeImprovement} enquiries for ${meta.value.business}, newest first. Click a lead to see it in full.`
        : '';
});

const emptyMessage = computed(() =>
    meta.value && !meta.value.seesEverything && !meta.value.homeImprovement
        ? "Your account isn't linked to a business yet, so there are no leads to show. Ask an administrator."
        : 'No leads yet.',
);

const replyToLabel = computed(() => {
    const replyTo = meta.value?.replyTo;

    return replyTo ? (replyTo.name ? `${replyTo.name} <${replyTo.email}>` : replyTo.email) : '';
});

function openLead(lead) {
    details.lead = lead;
    details.message = '';
    details.sent = '';
    sending.error.value = null;
    sending.fieldErrors.value = {};
    details.open = true;
}

async function sendEmail() {
    const response = await sending.run(() => leadsApi.email(portal.value, details.lead.id, details.message));

    if (response) {
        details.sent = response.message;
        details.message = '';
    }
}

onMounted(async () => {
    const result = await run(() => leadsApi.list(portal.value));

    if (result) {
        leads.value = result.data;
        meta.value = result.meta;
    }
});
</script>

<template>
    <PageHeader title="Leads" :subtitle="subtitle" />

    <AlertMessage :message="error" />

    <section class="panel">
        <p v-if="loading && !leads.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!leads.length" :message="emptyMessage" />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">Received</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Home improvement</th>
                    <th scope="col">Message</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="lead in leads"
                    :key="lead.id"
                    class="clickable-row"
                    tabindex="0"
                    :aria-label="`Open the lead from ${lead.name}`"
                    @click="openLead(lead)"
                    @keydown.enter.prevent="openLead(lead)"
                    @keydown.space.prevent="openLead(lead)"
                >
                    <td class="muted small">{{ formatDate(lead.createdAt) }}</td>
                    <td>{{ lead.name }}</td>
                    <td>{{ lead.homeImprovement.name }}</td>
                    <td :class="{ muted: !lead.details }">{{ truncate(lead.details, MESSAGE_EXTRACT) || 'No message' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <AppModal :open="details.open" :title="details.lead ? `Lead from ${details.lead.name}` : 'Lead'" @close="details.open = false">
        <template v-if="details.lead">
            <dl class="meta meta-on-accent">
                <dt>Name</dt>
                <dd>{{ details.lead.name }}</dd>
                <dt>Email</dt>
                <dd><a :href="`mailto:${details.lead.email}`">{{ details.lead.email }}</a></dd>
                <dt>Phone</dt>
                <dd><a :href="`tel:${details.lead.phone}`">{{ details.lead.phone }}</a></dd>
                <dt>Home improvement</dt>
                <dd>{{ details.lead.homeImprovement.name }}</dd>
                <dt>Received</dt>
                <dd>{{ formatDate(details.lead.createdAt) }}</dd>
                <dt>Message</dt>
                <dd class="pre-line">{{ details.lead.details ?? 'No message' }}</dd>
            </dl>

            <AlertMessage :message="details.sent" tone="success" />

            <form class="form-stack" novalidate @submit.prevent="sendEmail">
                <FormField
                    id="lead-email-message"
                    v-model="details.message"
                    :label="`Email ${details.lead.name}`"
                    multiline
                    rows="5"
                    :maxlength="MAX_EMAIL"
                    :hint="`Sent through the site. Replies go to ${replyToLabel}.`"
                    :errors="sending.fieldErrors.value.message"
                />
                <AlertMessage :message="sending.error.value" />
                <div class="button-row">
                    <button type="submit" class="button" :disabled="sending.loading.value || !details.message.trim()">
                        {{ sending.loading.value ? 'Sending…' : 'Send email' }}
                    </button>
                    <button type="button" class="button" @click="details.open = false">Close</button>
                </div>
            </form>
        </template>
    </AppModal>
</template>
