<script setup>
import { onMounted, ref } from 'vue';
import { businessesApi } from '@/api/businessesApi';
import { useRequest } from '@/composables/useRequest';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';

/**
 * Management dashboard card: the first 10 installer businesses by name, with
 * their type, primary contact, phone and address, and a button to the
 * Installers page. Only shown to those who may manage businesses
 * (PortalDashboard checks "manage-businesses"); the API checks it again.
 */
const SHOWN = 10;

const businesses = ref([]);
const { loading, error, run } = useRequest();

onMounted(async () => {
    businesses.value = (await run(() => businessesApi.list({ limit: SHOWN })))?.data ?? [];
});
</script>

<template>
    <section class="panel dashboard-card">
        <div class="dashboard-card-header">
            <h2>Installers</h2>
            <RouterLink :to="{ name: 'management-installers' }" class="button">View all installers</RouterLink>
        </div>

        <AlertMessage :message="error" />
        <p v-if="loading && !businesses.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!businesses.length" message="No installers yet." />
        <ul v-else class="card-list">
            <li v-for="business in businesses" :key="business.id" class="card-list-item">
                <div>
                    <strong>{{ business.businessName }}</strong>
                    <span>{{ business.type.name }} · {{ business.primaryContactName }} ({{ business.primaryContactEmail }})</span>
                    <span class="muted small">{{ business.phone }} · {{ business.address }}, {{ business.postcode }}</span>
                </div>
            </li>
        </ul>
    </section>
</template>
