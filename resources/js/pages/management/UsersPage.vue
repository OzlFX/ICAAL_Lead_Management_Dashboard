<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { usersApi } from '@/api/usersApi';
import { useAuth } from '@/composables/useAuth';
import { useRequest } from '@/composables/useRequest';
import { accessFromUser, emptyAccess, toAccessList } from '@/utils/portalAccess';
import { formatDate } from '@/utils/formatDate';
import AlertMessage from '@/components/AlertMessage.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/FormField.vue';
import FormSection from '@/components/FormSection.vue';
import PageHeader from '@/components/PageHeader.vue';
import PortalAccessFields from '@/components/users/PortalAccessFields.vue';

/**
 * User management for Super Admins: add and remove users, and set which
 * portals they may use with which role. The server enforces the role too
 * (portal.role middleware), so this page is only a view onto that API.
 */
const route = useRoute();
const auth = useAuth();
const portal = computed(() => route.meta.portal);
const me = computed(() => auth.user.value?.id);

const users = ref([]);
const options = ref({ portals: [], roles: [] });
const notice = ref('');

const list = useRequest();
const adding = useRequest({ visibleFields: ['email'] });
const editing = useRequest();

const newUser = reactive({ email: '', access: {} });
const editTarget = ref(null);
const editAccess = ref({});

async function load() {
    const result = await list.run(() => usersApi.list());

    if (result) {
        users.value = result.data;
        options.value = result.meta;
        newUser.access = { ...emptyAccess(result.meta.portals), [portal.value]: 'staff' };
    }
}

function describe(user) {
    return user.portals.map((p) => `${p.label}: ${p.role.label}`).join(' · ') || 'No portal access';
}

async function addUser() {
    notice.value = '';
    const created = await adding.run(() =>
        usersApi.create({ email: newUser.email, access: toAccessList(newUser.access) }),
    );

    if (created) {
        notice.value = `${created.email} was added and emailed a link to choose their password.`;
        newUser.email = '';
        await load();
    }
}

function startEdit(user) {
    notice.value = '';
    editTarget.value = user;
    editAccess.value = accessFromUser(options.value.portals, user);
}

async function saveAccess() {
    const updated = await editing.run(() =>
        usersApi.updateAccess(editTarget.value.id, toAccessList(editAccess.value)),
    );

    if (updated) {
        notice.value = `Access for ${updated.email} was updated.`;
        editTarget.value = null;
        await load();
    }
}

async function removeUser(user) {
    if (!window.confirm(`Remove ${user.email}? They will no longer be able to sign in.`)) {
        return;
    }

    notice.value = '';
    const done = await list.run(() => usersApi.remove(user.id));

    if (done !== undefined) {
        notice.value = `${user.email} was removed.`;
        if (editTarget.value?.id === user.id) {
            editTarget.value = null;
        }
        await load();
    }
}

onMounted(load);
</script>

<template>
    <PageHeader title="Users" subtitle="Add and remove users, and choose which portals they can use and their role." />

    <AlertMessage :message="notice" tone="success" />
    <AlertMessage :message="list.error.value" />

    <FormSection
        title="Add a user"
        description="They'll get an email with a link to choose their password."
    >
        <form class="form-stack" novalidate @submit.prevent="addUser">
            <FormField
                id="new-user-email"
                v-model="newUser.email"
                label="Email"
                type="email"
                autocomplete="off"
                :errors="adding.fieldErrors.value.email"
            />
            <PortalAccessFields
                id="new-user"
                v-model="newUser.access"
                :portals="options.portals"
                :roles="options.roles"
            />
            <AlertMessage :message="adding.error.value" />
            <div>
                <button type="submit" class="button" :disabled="adding.loading.value">
                    {{ adding.loading.value ? 'Adding…' : 'Add user' }}
                </button>
            </div>
        </form>
    </FormSection>

    <FormSection
        v-if="editTarget"
        :title="`Change access for ${editTarget.email}`"
        description="Untick a portal to take away access to it. A user needs at least one portal."
    >
        <form class="form-stack" novalidate @submit.prevent="saveAccess">
            <PortalAccessFields
                id="edit-user"
                v-model="editAccess"
                :portals="options.portals"
                :roles="options.roles"
            />
            <AlertMessage :message="editing.error.value" />
            <div class="button-row">
                <button type="submit" class="button" :disabled="editing.loading.value">
                    {{ editing.loading.value ? 'Saving…' : 'Save access' }}
                </button>
                <button type="button" class="button" @click="editTarget = null">Cancel</button>
            </div>
        </form>
    </FormSection>

    <section class="panel">
        <h2>All users</h2>
        <p v-if="list.loading.value && !users.length" class="muted">Loading…</p>
        <EmptyState v-else-if="!users.length" message="No users yet." />
        <table v-else class="table">
            <thead>
                <tr>
                    <th scope="col">Email</th>
                    <th scope="col">Portal access</th>
                    <th scope="col">Added</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users" :key="user.id">
                    <td>
                        {{ user.email }}
                        <span v-if="user.id === me" class="badge">You</span>
                    </td>
                    <td>{{ describe(user) }}</td>
                    <td class="muted small">{{ formatDate(user.createdAt) }}</td>
                    <td class="table-actions">
                        <template v-if="user.id !== me">
                            <button type="button" class="button button-secondary" @click="startEdit(user)">
                                Edit access
                            </button>
                            <button type="button" class="button button-danger" @click="removeUser(user)">
                                Remove
                            </button>
                        </template>
                    </td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
