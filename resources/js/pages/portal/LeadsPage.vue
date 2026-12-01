<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Leads page, shared by every portal. The server decides which enquiries
 * are listed: Management sees all of them, an installer sees the ones whose
 * home improvement is their business's type.
 */
const route = useRoute();
const leads = ref([]);
const meta = ref(null);
const { loading, error, run } = useRequest();

const subtitle = computed(() => {
    if (!meta.value) {
        return '';
    }

    if (meta.value.seesEverything) {
        return 'Every enquiry sent through the enquiry form, newest first.';
    }

    return meta.value.homeImprovement
        ? `${meta.value.homeImprovement} enquiries for ${meta.value.business}, newest first.`
        : '';
});

const emptyMessage = computed(() =>
    meta.value && !meta.value.seesEverything && !meta.value.homeImprovement
        ? "Your account isn't linked to a business yet, so there are no leads to show. Ask an administrator."
        : 'No leads yet.',
);

onMounted(async () => {
    const result = await run(() => leadsApi.list(route.meta.portal));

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
                    <th scope="col">Name</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Home improvement</th>
                    <th scope="col">Details</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="lead in leads" :key="lead.id">
                    <td class="muted small">{{ formatDate(lead.createdAt) }}</td>
                    <td>{{ lead.name }}</td>
                    <td>
                        <a :href="`mailto:${lead.email}`">{{ lead.email }}</a><br />
                        <a :href="`tel:${lead.phone}`" class="muted small">{{ lead.phone }}</a>
                    </td>
                    <td>{{ lead.homeImprovement.name }}</td>
                    <td class="pre-line">{{ lead.details ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
