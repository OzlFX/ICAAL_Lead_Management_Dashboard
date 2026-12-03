<script setup>
import { onMounted, ref } from 'vue';
import { businessSettingsApi } from '@/api/businessSettingsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import { truncate } from '@/utils/truncate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';

/**
 * Installer dashboard card: the 10 newest emails this business sent to its
 * leads' customers from the Leads page, with who they went to, an extract
 * of the message, who sent it and when. Shown to installers with a
 * business ("view-own-business"); the server only ever returns their own
 * business's emails.
 */
const SHOWN = 10;
const EXTRACT = 80;

const emails = ref([]);
const { loading, error, run } = useRequest();

onMounted(async () => {
    emails.value = (await run(() => businessSettingsApi.sentEmails({ limit: SHOWN }))) ?? [];
});

function recipient(email) {
    return email.to.name ? `${email.to.name} <${email.to.email}>` : email.to.email;
}
</script>

<template>
    <section class="panel dashboard-card sent-emails-card">
        <div class="dashboard-card-header">
            <h2>Sent Emails</h2>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !emails.length" class="muted">Loading…</p>
        <EmptyState
            v-else-if="!emails.length"
            message="No emails sent yet. Open a lead on the Leads page to email its customer."
        />
        <ul v-else class="card-list">
            <li v-for="email in emails" :key="email.id" class="card-list-item">
                <div>
                    <strong>To {{ recipient(email) }}</strong>
                    <span>{{ truncate(email.message, EXTRACT) }}</span>
                    <span class="muted small">
                        {{ email.subject }} · sent by {{ email.sentBy }} · {{ formatDate(email.sentAt) }}
                    </span>
                </div>
            </li>
        </ul>
    </section>
</template>
