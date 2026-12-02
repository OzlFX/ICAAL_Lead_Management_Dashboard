<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { leadsApi } from '@/api/leadsApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import { truncate } from '@/utils/truncate';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/FormField.vue';
import FormRadioGroup from '@/components/FormRadioGroup.vue';
import FormSection from '@/components/FormSection.vue';
import FormSelect from '@/components/FormSelect.vue';
import LeadStatusBadge from '@/components/leads/LeadStatusBadge.vue';
import LeadNotes from '@/components/leads/LeadNotes.vue';
import LeadStatusHistory from '@/components/leads/LeadStatusHistory.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Leads page, shared by every portal. The server decides which enquiries
 * are listed (and may be emailed or assigned): Management sees all of them
 * and can assign them to a business; installers see the leads assigned to
 * their business.
 *
 * Clicking a lead opens its full details with a box to email the client.
 * Management also gets "Assign" and "Reject" buttons on each lead; the
 * installer business gets "Update status" (In Progress, Won, Lost), except
 * on leads Management rejected. The server sends whether each is allowed,
 * the choices, and the statuses that can't be changed.
 *
 * Everyone can filter the list by status and source (kept in the URL as
 * ?status= and ?source=). The source options are only the sources of the
 * leads this user may see.
 */
const REJECTED = 'rejected';
const MESSAGE_EXTRACT = 55;
const MAX_EMAIL = 5000;

const route = useRoute();
const router = useRouter();
const portal = computed(() => route.meta.portal);
const statusFilter = ref(typeof route.query.status === 'string' ? route.query.status : '');
const sourceFilter = ref(typeof route.query.source === 'string' ? route.query.source : '');
const leads = ref([]);
const meta = ref(null);
const notice = ref('');
const { loading, error, run } = useRequest();

const canAllocate = computed(() => Boolean(meta.value?.canAllocate));
const statusChoices = computed(() => meta.value?.statusChoices ?? []);
const canReject = computed(() => statusChoices.value.some((choice) => choice.slug === REJECTED));
// "Update status" choices: everything this user may set apart from Rejected.
const statusOptions = computed(() =>
    statusChoices.value
        .filter((choice) => choice.slug !== REJECTED)
        .map((choice) => ({ value: choice.slug, label: choice.label })),
);
const canMoveOn = computed(() => statusOptions.value.length > 0);
const hasActions = computed(() => canAllocate.value || canReject.value || canMoveOn.value);

function isLocked(lead) {
    return (meta.value?.lockedStatuses ?? []).includes(lead.status.slug);
}

const details = reactive({ open: false, lead: null, message: '', sent: '' });
const sending = useRequest({ visibleFields: ['message'] });

const assign = reactive({ open: false, lead: null, businessId: '' });
const assigning = useRequest({ visibleFields: ['business_id'] });

const statusForm = reactive({ open: false, lead: null, status: '' });
const updatingStatus = useRequest({ visibleFields: ['status'] });

const reject = reactive({ open: false, lead: null });
const rejecting = useRequest();

const subtitle = computed(() => {
    if (!meta.value) {
        return '';
    }

    if (meta.value.seesEverything) {
        return 'Every enquiry, newest first. Click a lead to see it in full.';
    }

    return meta.value.business
        ? `Leads assigned to ${meta.value.business}, newest first. Click a lead to see it in full.`
        : '';
});

const filterOptions = computed(() => [
    { value: '', label: 'All statuses' },
    ...(meta.value?.statusFilters ?? []).map((s) => ({ value: s.slug, label: s.label })),
]);
const sourceOptions = computed(() => {
    const sources = meta.value?.sourceFilters ?? [];
    // Keep a source picked from the URL even when no lead has it any more.
    const all = sourceFilter.value && !sources.includes(sourceFilter.value) ? [...sources, sourceFilter.value] : sources;

    return [{ value: '', label: 'All sources' }, ...all.map((source) => ({ value: source, label: source }))];
});
const canFilter = computed(() => (meta.value?.statusFilters ?? []).length > 0);

const emptyMessage = computed(() => {
    const filtered = filterOptions.value.find((o) => o.value && o.value === statusFilter.value);

    if (filtered || sourceFilter.value) {
        return 'No leads match these filters.';
    }

    if (meta.value && !meta.value.seesEverything && !meta.value.business) {
        return "Your account isn't linked to a business yet, so there are no leads to show. Ask an administrator.";
    }

    return meta.value && !meta.value.seesEverything ? 'No leads have been assigned to your business yet.' : 'No leads yet.';
});

// The address emails to clients are sent from (and replies go to).
const senderLabel = computed(() => {
    const sender = meta.value?.sender;

    return sender ? (sender.name ? `${sender.name} <${sender.email}>` : sender.email) : '';
});

const businessOptions = computed(() => [
    { value: '', label: 'Not assigned' },
    ...(meta.value?.businesses ?? []).map((b) => ({ value: b.id, label: `${b.name} (${b.type})` })),
]);

function replaceLead(updated) {
    // A lead that no longer matches the status filter leaves the list.
    if (statusFilter.value && updated.status.slug !== statusFilter.value) {
        leads.value = leads.value.filter((lead) => lead.id !== updated.id);

        return;
    }

    leads.value = leads.value.map((lead) => (lead.id === updated.id ? updated : lead));
}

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

function openAssign(lead) {
    notice.value = '';
    assign.lead = lead;
    assign.businessId = lead.business?.id ?? '';
    assigning.error.value = null;
    assigning.fieldErrors.value = {};
    assign.open = true;
}

async function saveAssign() {
    const updated = await assigning.run(() => leadsApi.allocate(assign.lead.id, assign.businessId || null));

    if (updated) {
        replaceLead(updated);
        notice.value = updated.business
            ? `The lead from ${updated.customer.name} was assigned to ${updated.business.name}.`
            : `The lead from ${updated.customer.name} is no longer assigned.`;
        assign.open = false;
    }
}

function openStatus(lead) {
    notice.value = '';
    statusForm.lead = lead;
    // Pre-select the current status when it's one of the choices.
    statusForm.status = statusOptions.value.some((o) => o.value === lead.status.slug) ? lead.status.slug : '';
    updatingStatus.error.value = null;
    updatingStatus.fieldErrors.value = {};
    statusForm.open = true;
}

async function saveStatus() {
    const updated = await updatingStatus.run(() =>
        leadsApi.updateStatus(portal.value, statusForm.lead.id, statusForm.status),
    );

    if (updated) {
        replaceLead(updated);
        notice.value = `The lead from ${updated.customer.name} is now ${updated.status.label}.`;
        statusForm.open = false;
    }
}

function openReject(lead) {
    notice.value = '';
    reject.lead = lead;
    rejecting.error.value = null;
    reject.open = true;
}

async function confirmReject() {
    const updated = await rejecting.run(() => leadsApi.updateStatus(portal.value, reject.lead.id, REJECTED));

    if (updated) {
        replaceLead(updated);
        notice.value = `The lead from ${updated.customer.name} was rejected.`;
        reject.open = false;
    }
}

async function loadLeads() {
    const result = await run(() =>
        leadsApi.list(portal.value, { status: statusFilter.value, source: sourceFilter.value }),
    );

    if (result) {
        leads.value = result.data;
        meta.value = result.meta;
    }
}

// Either filter changing reloads the list, and the URL keeps both.
watch([statusFilter, sourceFilter], ([status, source]) => {
    notice.value = '';
    leads.value = [];
    router.replace({ query: { ...route.query, status: status || undefined, source: source || undefined } });
    loadLeads();
});

onMounted(loadLeads);
</script>

<template>
    <PageHeader title="Leads" :subtitle="subtitle" />

    <FormSection v-if="canFilter" class="filter-bar">
        <FormSelect id="leads-status-filter" v-model="statusFilter" label="Status" :options="filterOptions" />
        <FormSelect id="leads-source-filter" v-model="sourceFilter" label="Source" :options="sourceOptions" />
    </FormSection>

    <AlertMessage :message="notice" tone="success" />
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
                    <th scope="col">Source</th>
                    <th scope="col">Message</th>
                    <th scope="col">Status</th>
                    <th v-if="canAllocate" scope="col">Business</th>
                    <th v-if="hasActions" scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="lead in leads"
                    :key="lead.id"
                    class="clickable-row"
                    tabindex="0"
                    :aria-label="`Open the lead from ${lead.customer.name}`"
                    @click="openLead(lead)"
                    @keydown.enter.self.prevent="openLead(lead)"
                    @keydown.space.self.prevent="openLead(lead)"
                >
                    <td class="muted small">{{ formatDate(lead.createdAt) }}</td>
                    <td>{{ lead.customer.name }}</td>
                    <td>{{ lead.homeImprovement.name }}</td>
                    <td class="muted small">{{ lead.source }}</td>
                    <td :class="{ muted: !lead.details }">{{ truncate(lead.details, MESSAGE_EXTRACT) || 'No message' }}</td>
                    <td><LeadStatusBadge :status="lead.status" /></td>
                    <td v-if="canAllocate" :class="{ muted: !lead.business }">{{ lead.business?.name ?? '—' }}</td>
                    <td v-if="hasActions" class="table-actions">
                        <button v-if="canAllocate" type="button" class="button button-secondary" @click.stop="openAssign(lead)">
                            Assign
                        </button>
                        <button
                            v-if="canReject && lead.status.slug !== REJECTED"
                            type="button"
                            class="button button-secondary"
                            @click.stop="openReject(lead)"
                        >
                            Reject
                        </button>
                        <button
                            v-if="canMoveOn && !isLocked(lead)"
                            type="button"
                            class="button button-secondary"
                            @click.stop="openStatus(lead)"
                        >
                            Update status
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <AppModal
        :open="details.open"
        :title="details.lead ? `Lead From ${details.lead.customer.name}` : 'Lead'"
        @close="details.open = false"
    >
        <template v-if="details.lead">
            <dl class="meta meta-on-accent">
                <dt>Name</dt>
                <dd>{{ details.lead.customer.name }}</dd>
                <dt>Email</dt>
                <dd><a :href="`mailto:${details.lead.customer.email}`">{{ details.lead.customer.email }}</a></dd>
                <dt>Phone</dt>
                <dd><a :href="`tel:${details.lead.customer.phone}`">{{ details.lead.customer.phone }}</a></dd>
                <dt>Address</dt>
                <dd class="pre-line">{{ details.lead.customer.address ?? '—' }}</dd>
                <dt>Postcode</dt>
                <dd>{{ details.lead.customer.postcode ?? '—' }}</dd>
                <dt>Home improvement</dt>
                <dd>{{ details.lead.homeImprovement.name }}</dd>
                <dt>Status</dt>
                <dd>{{ details.lead.status.label }}</dd>
                <template v-if="canAllocate">
                    <dt>Assigned to</dt>
                    <dd>{{ details.lead.business?.name ?? 'Not assigned' }}</dd>
                </template>
                <dt>Received</dt>
                <dd>{{ formatDate(details.lead.createdAt) }}</dd>
                <dt>Source</dt>
                <dd>{{ details.lead.source }}</dd>
                <dt>Message</dt>
                <dd class="pre-line">{{ details.lead.details ?? 'No message' }}</dd>
            </dl>

            <LeadNotes
                :portal="portal"
                :lead-id="details.lead.id"
                :can-add="Boolean(meta?.canAddNotes)"
                :show-business="canAllocate"
            />

            <LeadStatusHistory :portal="portal" :lead-id="details.lead.id" :show-business="canAllocate" />

            <AlertMessage :message="details.sent" tone="success" />

            <form class="form-stack" novalidate @submit.prevent="sendEmail">
                <FormField
                    id="lead-email-message"
                    v-model="details.message"
                    :label="`Email ${details.lead.customer.name}`"
                    multiline
                    rows="5"
                    :maxlength="MAX_EMAIL"
                    :hint="`Sent from ${senderLabel}, so replies come back there.`"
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

    <AppModal
        :open="assign.open"
        :title="assign.lead ? `Assign The Lead From ${assign.lead.customer.name}` : 'Assign Lead'"
        description="Choose the installer business this lead goes to. Only that business will see it."
        @close="assign.open = false"
    >
        <form v-if="assign.lead" class="form-stack" novalidate @submit.prevent="saveAssign">
            <FormSelect
                id="lead-assign-business"
                v-model="assign.businessId"
                label="Business"
                :options="businessOptions"
                :errors="assigning.fieldErrors.value.business_id"
            />
            <p class="field-hint">This is a {{ assign.lead.homeImprovement.name }} enquiry.</p>
            <AlertMessage :message="assigning.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="assigning.loading.value">
                    {{ assigning.loading.value ? 'Saving…' : 'Save' }}
                </button>
                <button type="button" class="button" @click="assign.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>

    <AppModal
        :open="statusForm.open"
        :title="statusForm.lead ? `Update The Lead From ${statusForm.lead.customer.name}` : 'Update Status'"
        :description="statusForm.lead ? `It's ${statusForm.lead.status.label} now.` : ''"
        @close="statusForm.open = false"
    >
        <form v-if="statusForm.lead" class="form-stack" novalidate @submit.prevent="saveStatus">
            <FormRadioGroup
                v-model="statusForm.status"
                name="lead-status"
                label="Status"
                :options="statusOptions"
                :errors="updatingStatus.fieldErrors.value.status"
            />
            <AlertMessage :message="updatingStatus.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="updatingStatus.loading.value || !statusForm.status">
                    {{ updatingStatus.loading.value ? 'Saving…' : 'Save' }}
                </button>
                <button type="button" class="button" @click="statusForm.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>

    <AppModal
        :open="reject.open"
        :title="reject.lead ? `Reject The Lead From ${reject.lead.customer.name}?` : 'Reject Lead'"
        description="It stays on the Leads page marked Rejected, and the business it's assigned to can't change its status. To bring it back, assign it again."
        @close="reject.open = false"
    >
        <form v-if="reject.lead" class="form-stack" novalidate @submit.prevent="confirmReject">
            <AlertMessage :message="rejecting.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="rejecting.loading.value">
                    {{ rejecting.loading.value ? 'Rejecting…' : 'Reject lead' }}
                </button>
                <button type="button" class="button" @click="reject.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>
</template>
