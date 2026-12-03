<script setup>
import { onMounted, ref } from 'vue';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';
import LeadStatusBadge from '@/components/leads/LeadStatusBadge.vue';

/**
 * Dashboard card: the 10 most recent leads this user may see, with a button
 * to the Leads page. Shown to everyone; the server decides which leads
 * (Management: all; installers: those assigned to their business).
 */
const props = defineProps({
    portal: { type: String, required: true },
});

const RECENT = 10;

const leads = ref([]);
const { loading, error, run } = useRequest();

onMounted(async () => {
    leads.value = (await run(() => leadsApi.list(props.portal, { limit: RECENT })))?.data ?? [];
});
</script>

<template>
    <section class="panel dashboard-card">
        <div class="dashboard-card-header">
            <h2>Leads</h2>
            <RouterLink :to="{ name: `${portal}-leads` }" class="button">View all leads</RouterLink>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !leads.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!leads.length" message="No leads yet." />
        <ul v-else class="card-list">
            <li v-for="lead in leads" :key="lead.id" class="card-list-item">
                <div>
                    <strong>{{ lead.customer.name }}</strong>
                    <span class="muted small">{{ lead.homeImprovement.name }} · {{ formatDate(lead.createdAt) }}</span>
                </div>
                <LeadStatusBadge :status="lead.status" />
            </li>
        </ul>
    </section>
</template>
