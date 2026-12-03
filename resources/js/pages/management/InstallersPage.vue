<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { businessesApi } from '@/api/businessesApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import BusinessDetails from '@/components/businesses/BusinessDetails.vue';
import BusinessFormFields from '@/components/businesses/BusinessFormFields.vue';
import BusinessLeads from '@/components/businesses/BusinessLeads.vue';
import BusinessUsers from '@/components/businesses/BusinessUsers.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';

/**
 * Installers page (Management portal, Super Admins and Admins; the server
 * checks that on every request): the installer businesses.
 *
 * - Click a business (anywhere on its row) to see every detail in a wide
 *   popup, with the leads assigned to it, and a Manage Users button that
 *   opens its users in their own popup: add, remove, disable and enable
 *   them there.
 * - Add and Edit open a popup. Edit also manages the business's users
 *   (the same BusinessUsers as the details popup).
 * - Delete archives the business (after a confirmation popup): its leads
 *   go back to Unallocated and its accounts are archived.
 * - "Archived businesses" lists the archived ones, each with Restore.
 */
const TEXT_FIELDS = ['businessName', 'primaryContactName', 'primaryContactEmail', 'phone', 'address', 'postcode'];

const businesses = ref([]);
const archived = ref([]);
const types = ref([]);
const notice = ref('');
const showArchived = ref(false);

const list = useRequest();
const archivedList = useRequest();
const saving = useRequest({ visibleFields: [...TEXT_FIELDS, 'typeId'] });
const removing = useRequest();
const restoring = useRequest();

const modal = reactive({ open: false, business: null, form: {} });
const modalTitle = computed(() => (modal.business ? `Edit ${modal.business.businessName}` : 'Add A Business'));

// The details popup a row opens, the Delete confirmation and the Restore confirmation.
const details = reactive({ open: false, business: null });
const managingUsers = ref(false);
const removal = reactive({ open: false, business: null });
const restoral = reactive({ open: false, business: null });

async function load() {
    const result = await list.run(() => businessesApi.list());

    if (result) {
        businesses.value = result.data;
        types.value = result.meta.types;
    }
}

async function loadArchived() {
    archived.value = (await archivedList.run(() => businessesApi.archived())) ?? [];
}

async function toggleArchived() {
    notice.value = '';
    showArchived.value = !showArchived.value;

    if (showArchived.value) {
        await loadArchived();
    }
}

function openDetails(business) {
    notice.value = '';
    details.business = business;
    managingUsers.value = false;
    details.open = true;
}

function open(business = null) {
    details.open = false;
    notice.value = '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    modal.business = business;
    modal.form = {
        ...Object.fromEntries(TEXT_FIELDS.map((field) => [field, business?.[field] ?? ''])),
        typeId: business ? String(business.type.id) : '',
    };
    modal.open = true;
}

async function save() {
    const form = { ...modal.form, typeId: modal.form.typeId ? Number(modal.form.typeId) : null };
    const saved = await saving.run(() =>
        modal.business ? businessesApi.update(modal.business.id, form) : businessesApi.create(form),
    );

    if (saved) {
        notice.value = `${saved.businessName} was ${modal.business ? 'updated' : 'added'}.`;
        modal.open = false;
        await load();
    }
}

function openRemoval(business) {
    details.open = false;
    notice.value = '';
    removing.error.value = null;
    removal.business = business;
    removal.open = true;
}

function plural(count, word) {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

async function confirmRemoval() {
    const business = removal.business;
    const result = await removing.run(() => businessesApi.archive(business.id));

    if (result) {
        const parts = [`${plural(result.unassignedLeads, 'lead')} unassigned`, `${plural(result.archivedAccounts, 'account')} archived`];

        if (result.removedAccess > 0) {
            parts.push(`${plural(result.removedAccess, 'account')} lost access to it`);
        }

        notice.value = `${business.businessName} was deleted: ${parts.join(', ')}.`;
        removal.open = false;
        await load();
    }
}

function openRestoral(business) {
    notice.value = '';
    restoring.error.value = null;
    restoral.business = business;
    restoral.open = true;
}

async function confirmRestoral() {
    const restored = await restoring.run(() => businessesApi.restore(restoral.business.id));

    if (restored) {
        notice.value = `${restored.businessName} was restored. Enable its users from its details when they need to sign in again.`;
        restoral.open = false;
        await Promise.all([load(), loadArchived()]);
    }
}

onMounted(load);
</script>

<template>
    <PageHeader
        title="Installers"
        subtitle="The installer businesses and their users. Click a business to see it in full and manage its users."
    >
        <template #actions>
            <button type="button" class="button" @click="toggleArchived">
                {{ showArchived ? 'Hide archived' : 'Archived businesses' }}
            </button>
            <button type="button" class="button" @click="open()">Add business</button>
        </template>
    </PageHeader>

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="list.error.value" />

    <section class="panel">
        <p v-if="list.loading.value && !businesses.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!businesses.length" message="No businesses yet." />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">Business</th>
                    <th scope="col">Type</th>
                    <th scope="col">Primary contact</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Address</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="business in businesses"
                    :key="business.id"
                    class="clickable-row"
                    tabindex="0"
                    :aria-label="`Open ${business.businessName}`"
                    @click="openDetails(business)"
                    @keydown.enter.self.prevent="openDetails(business)"
                    @keydown.space.self.prevent="openDetails(business)"
                >
                    <td>{{ business.businessName }}</td>
                    <td>{{ business.type.name }}</td>
                    <td>
                        {{ business.primaryContactName }}<br />
                        <span class="muted small">{{ business.primaryContactEmail }}</span>
                    </td>
                    <td>{{ business.phone }}</td>
                    <td class="pre-line">{{ business.address }}<br />{{ business.postcode }}</td>
                    <td class="table-actions">
                        <button type="button" class="button button-secondary" @click.stop="open(business)">Edit</button>
                        <button type="button" class="button button-danger" @click.stop="openRemoval(business)">
                            Delete
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <section v-if="showArchived" class="panel" aria-labelledby="archived-businesses-title">
        <h2 id="archived-businesses-title">Archived Businesses</h2>
        <AlertMessage :message="archivedList.error.value" />
        <p v-if="archivedList.loading.value && !archived.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!archivedList.error.value && !archived.length" message="No archived businesses." />
        <table v-else-if="archived.length" class="table">
            <thead>
                <tr>
                    <th scope="col">Business</th>
                    <th scope="col">Type</th>
                    <th scope="col">Primary contact</th>
                    <th scope="col">Archived</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="business in archived" :key="business.id">
                    <td>{{ business.businessName }}</td>
                    <td>{{ business.type.name }}</td>
                    <td>
                        {{ business.primaryContactName }}<br />
                        <span class="muted small">{{ business.primaryContactEmail }}</span>
                    </td>
                    <td>{{ formatDate(business.archivedAt) }}</td>
                    <td class="table-actions">
                        <button type="button" class="button button-secondary" @click="openRestoral(business)">Restore</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <AppModal
        :open="details.open"
        :title="details.business?.businessName ?? 'Business'"
        size="wide"
        @close="details.open = false"
    >
        <template v-if="details.business">
            <BusinessDetails :business="details.business" />
            <BusinessLeads :business-id="details.business.id" />
            <section class="business-users" aria-labelledby="business-users-summary-title">
                <div class="business-users-header">
                    <h3 id="business-users-summary-title">Users</h3>
                    <button type="button" class="button" @click="managingUsers = true">Manage Users</button>
                </div>
            </section>
            <div class="button-row">
                <button type="button" class="button" @click="open(details.business)">Edit</button>
                <button type="button" class="button" @click="openRemoval(details.business)">Delete</button>
                <button type="button" class="button" @click="details.open = false">Close</button>
            </div>

            <!-- Inside the details popup, so it opens on top of it. -->
            <AppModal
                :open="managingUsers"
                title="Manage Users"
                :description="details.business.businessName"
                @close="managingUsers = false"
            >
                <BusinessUsers :business-id="details.business.id" />
            </AppModal>
        </template>
    </AppModal>

    <AppModal :open="modal.open" :title="modalTitle" @close="modal.open = false">
        <form class="form-stack" novalidate @submit.prevent="save">
            <BusinessFormFields v-model="modal.form" :types="types" :errors="saving.fieldErrors.value" />
            <AlertMessage :message="saving.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="saving.loading.value">
                    {{ saving.loading.value ? 'Saving…' : modal.business ? 'Save changes' : 'Add business' }}
                </button>
                <button type="button" class="button" @click="modal.open = false">Cancel</button>
            </div>
        </form>
        <!-- Outside the form: adding, removing, disabling and enabling users take effect at once. -->
        <BusinessUsers v-if="modal.business" class="business-users-separated" :business-id="modal.business.id" />
    </AppModal>

    <AppModal
        :open="removal.open"
        :title="removal.business ? `Delete ${removal.business.businessName}?` : 'Delete Business'"
        @close="removal.open = false"
    >
        <form v-if="removal.business" class="form-stack" novalidate @submit.prevent="confirmRemoval">
            <p>The business will be archived and removed from every list. When it's deleted:</p>
            <ul class="confirm-list">
                <li>every lead assigned to it goes back to Unallocated, ready to assign again;</li>
                <li>every account connected to it is archived, so it can no longer sign in;</li>
                <li>its leads keep their history, notes and sent emails.</li>
            </ul>
            <p>You can restore it later from Archived businesses.</p>
            <AlertMessage :message="removing.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="removing.loading.value">
                    {{ removing.loading.value ? 'Deleting…' : 'Delete business' }}
                </button>
                <button type="button" class="button" @click="removal.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>

    <AppModal
        :open="restoral.open"
        :title="restoral.business ? `Restore ${restoral.business.businessName}?` : 'Restore Business'"
        @close="restoral.open = false"
    >
        <form v-if="restoral.business" class="form-stack" novalidate @submit.prevent="confirmRestoral">
            <p>The business comes back on every list and can be given leads and users again.</p>
            <ul class="confirm-list">
                <li>leads unassigned when it was deleted stay where they are now;</li>
                <li>its accounts stay disabled: enable each one from the business's Users.</li>
            </ul>
            <AlertMessage :message="restoring.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="restoring.loading.value">
                    {{ restoring.loading.value ? 'Restoring…' : 'Restore business' }}
                </button>
                <button type="button" class="button" @click="restoral.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>
</template>
