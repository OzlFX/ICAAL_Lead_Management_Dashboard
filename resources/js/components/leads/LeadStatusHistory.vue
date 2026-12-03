<script setup>
import { ref, watch } from 'vue';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import LeadStatusBadge from '@/components/leads/LeadStatusBadge.vue';

/**
 * A lead's status history, oldest first, for its details popup (accent
 * background). The server decides what each viewer sees: installers only
 * the time the lead was theirs, with Management's people shown as "ICAAL".
 *
 * @prop showBusiness  show which business the lead was with (Management)
 */
const props = defineProps({
    portal: { type: String, required: true },
    leadId: { type: Number, required: true },
    showBusiness: { type: Boolean, default: false },
});

const entries = ref([]);
const { loading, error, run } = useRequest();

watch(
    () => props.leadId,
    async (id) => {
        entries.value = [];
        entries.value = (await run(() => leadsApi.history(props.portal, id))) ?? [];
    },
    { immediate: true },
);
</script>

<template>
    <section class="status-history" aria-labelledby="status-history-title">
        <h3 id="status-history-title">Status History</h3>
        <AlertMessage :message="error" />
        <p v-if="loading" class="status-history-note">Loading…</p>
        <p v-else-if="!error && !entries.length" class="status-history-note">No history yet.</p>
        <ol v-else class="status-history-list">
            <li v-for="entry in entries" :key="entry.id">
                <LeadStatusBadge :status="entry.status" />
                <span class="status-history-note">
                    {{ formatDate(entry.changedAt) }} · {{ entry.changedBy }}
                    <template v-if="showBusiness && entry.business"> · {{ entry.business.name }}</template>
                </span>
            </li>
        </ol>
    </section>
</template>
