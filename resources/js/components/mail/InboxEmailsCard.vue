<script setup>
import { onMounted, ref } from 'vue';
import { mailApi } from '@/api/mailApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';

/**
 * Management dashboard card: the 10 newest emails the app has sent, as
 * caught by the local mail inbox (development only), with a button to the
 * inbox. Each email opens there. PortalDashboard only shows it when the
 * inbox is enabled (config.mailInboxEnabled); the server refuses otherwise.
 */
const SHOWN = 10;

const emails = ref([]);
const { loading, error, run } = useRequest();

onMounted(async () => {
    emails.value = (await run(() => mailApi.list({ limit: SHOWN }))) ?? [];
});

function recipients(email) {
    return email.to.map((r) => (r.name ? `${r.name} <${r.email}>` : r.email)).join(', ');
}
</script>

<template>
    <section class="panel dashboard-card">
        <div class="dashboard-card-header">
            <h2>Emails</h2>
            <RouterLink :to="{ name: 'inbox' }" class="button">View inbox</RouterLink>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !emails.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!emails.length" message="No emails sent yet." />
        <ul v-else class="card-list">
            <li v-for="email in emails" :key="email.id" class="card-list-item">
                <div>
                    <RouterLink :to="{ name: 'inbox', query: { email: email.id } }" class="card-list-link">
                        <strong>{{ email.subject }}</strong>
                    </RouterLink>
                    <span>To {{ recipients(email) }}</span>
                    <span class="muted small">{{ formatDate(email.caughtAt) }}</span>
                </div>
            </li>
        </ul>
    </section>
</template>
