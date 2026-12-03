<script setup>
import { ref, watch } from 'vue';
import { businessesApi } from '@/api/businessesApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import { truncate } from '@/utils/truncate';
import AlertMessage from '@/components/AlertMessage.vue';
import LeadStatusBadge from '@/components/leads/LeadStatusBadge.vue';

/**
 * The leads assigned to a business, newest first, in its details popup on
 * the Installers page (accent background). One row per lead: when it came
 * in, the customer's contact details and address, what it's about, where it
 * came from, an extract of its message and its status.
 */
const props = defineProps({
    businessId: { type: String, required: true },
});

const MESSAGE_EXTRACT = 80;

const leads = ref([]);
const { loading, error, run } = useRequest();

watch(
    () => props.businessId,
    async (id) => {
        leads.value = [];
        leads.value = (await run(() => businessesApi.leads(id))) ?? [];
    },
    { immediate: true },
);
</script>

<template>
    <section class="business-leads" aria-labelledby="business-leads-title">
        <h3 id="business-leads-title">Leads</h3>
        <AlertMessage :message="error" />
        <p v-if="loading && !leads.length" class="status-history-note">Loading…</p>
        <p v-else-if="!error && !leads.length" class="status-history-note">No leads are assigned to this installer.</p>
        <div v-else-if="leads.length" class="business-leads-scroll">
            <table class="table business-leads-table">
                <thead>
                    <tr>
                        <th scope="col">Received</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Address</th>
                        <th scope="col">Lead</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="lead in leads" :key="lead.id">
                        <td class="nowrap">{{ formatDate(lead.createdAt) }}</td>
                        <td>
                            <strong>{{ lead.customer.name }}</strong><br />
                            {{ lead.customer.email }}<br />
                            {{ lead.customer.phone }}
                        </td>
                        <td class="pre-line">{{ lead.customer.address ?? '' }}<br />{{ lead.customer.postcode ?? '' }}</td>
                        <td>
                            {{ lead.homeImprovement.name }}<br />
                            <span class="small">Source: {{ lead.source }}</span>
                        </td>
                        <td>{{ truncate(lead.details, MESSAGE_EXTRACT) || 'No message' }}</td>
                        <td><LeadStatusBadge :status="lead.status" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
