<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { usersApi } from '@/api/usersApi';
import { useRequest } from '@/composables/useRequest';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import AppModal from '@/components/AppModal.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import UserFormFields from '@/components/users/UserFormFields.vue';

/**
 * Users page, shared by every portal that has one (/{portal}/users).
 *
 * What it lists, and which rows can be edited or removed, comes from the
 * server (each user's `canManage`), which enforces the same rules on every
 * request. Management: Super Admins and Admins. Installer: Admins, for
 * their own business.
 */
const route = useRoute();
const portal = computed(() => route.meta.portal);

const users = ref([]);
const options = ref({ portals: [], roles: [], businesses: [], businessFixed: false });
const notice = ref('');

const list = useRequest();
const saving = useRequest({ visibleFields: ['email', 'portal', 'role', 'business_id'] });

const modal = reactive({ open: false, user: null, form: {} });
const modalTitle = computed(() => (modal.user ? `Edit ${modal.user.email}` : 'Add a user'));

async function load() {
    const result = await list.run(() => usersApi.list(portal.value));

    if (result) {
        users.value = result.data;
        options.value = result.meta;
    }
}

function describeAccess(user) {
    return user.portals.map((p) => `${p.label}: ${p.role.label}`).join(' · ') || 'No portal access';
}

function businessOf(user) {
    return user.portals.find((p) => p.business)?.business.name ?? '—';
}

function defaultBusiness() {
    return options.value.businessFixed ? (options.value.businesses[0]?.id ?? '') : '';
}

function openAdd() {
    notice.value = '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    modal.user = null;
    modal.form = {
        email: '',
        portal: options.value.portals[0]?.type ?? '',
        role: 'staff',
        businessId: defaultBusiness(),
    };
    modal.open = true;
}

function openEdit(user) {
    notice.value = '';
    saving.error.value = null;
    saving.fieldErrors.value = {};
    const access = user.portals[0];
    modal.user = user;
    modal.form = {
        email: user.email,
        portal: access?.type ?? options.value.portals[0]?.type ?? '',
        role: access?.role.slug ?? 'staff',
        businessId: access?.business?.id ?? defaultBusiness(),
    };
    modal.open = true;
}

async function save() {
    const details = {
        email: modal.form.email,
        portal: modal.form.portal,
        role: modal.form.role,
        business_id: modal.form.portal === 'installer' ? modal.form.businessId || null : null,
    };

    const saved = await saving.run(() =>
        modal.user
            ? usersApi.update(portal.value, modal.user.id, details)
            : usersApi.create(portal.value, details),
    );

    if (saved) {
        notice.value = modal.user
            ? `${saved.email} was updated.`
            : `${saved.email} was added and emailed a link to choose their password.`;
        modal.open = false;
        await load();
    }
}

async function removeUser(user) {
    if (!window.confirm(`Remove ${user.email}? They will no longer be able to sign in.`)) {
        return;
    }

    notice.value = '';
    const done = await list.run(() => usersApi.remove(portal.value, user.id));

    if (done !== undefined) {
        notice.value = `${user.email} was removed.`;
        await load();
    }
}

onMounted(load);
</script>

<template>
    <PageHeader title="Users" subtitle="Add and remove users, and choose their portal, role and business.">
        <template #actions>
            <button type="button" class="button" :disabled="!options.portals.length" @click="openAdd">Add user</button>
        </template>
    </PageHeader>

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="list.error.value" />

    <section class="panel">
        <p v-if="list.loading.value && !users.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!users.length" message="No users yet." />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">Email</th>
                    <th scope="col">Portal and role</th>
                    <th scope="col">Business</th>
                    <th scope="col">Added</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users" :key="user.id">
                    <td>{{ user.email }}</td>
                    <td>{{ describeAccess(user) }}</td>
                    <td>{{ businessOf(user) }}</td>
                    <td class="muted small">{{ formatDate(user.createdAt) }}</td>
                    <td class="table-actions">
                        <template v-if="user.canManage">
                            <button type="button" class="button button-secondary" @click="openEdit(user)">Edit user</button>
                            <button type="button" class="button button-danger" @click="removeUser(user)">Remove</button>
                        </template>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <AppModal
        :open="modal.open"
        :title="modalTitle"
        :description="modal.user ? '' : 'They\'ll get an email with a link to choose their password.'"
        @close="modal.open = false"
    >
        <form class="form-stack" novalidate @submit.prevent="save">
            <UserFormFields v-model="modal.form" :options="options" :errors="saving.fieldErrors.value" />
            <AlertMessage :message="saving.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="saving.loading.value">
                    {{ saving.loading.value ? 'Saving…' : modal.user ? 'Save changes' : 'Add user' }}
                </button>
                <button type="button" class="button" @click="modal.open = false">Cancel</button>
            </div>
        </form>
    </AppModal>
</template>
